<?php
namespace App\Http\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Services\AvailabilityService;
use App\Services\MapService;
use App\Services\PricingService;

final class AdminController
{
    private function guard()
    {
        Auth::requireRole(['owner','admin']);
    }

    public function dashboard()
    {
        $this->guard();
        $stats = [
            'active_villas'=>(int)db()->scalar("SELECT COUNT(*) FROM villas WHERE status='active' AND deleted_at IS NULL"),
            'review_villas'=>(int)db()->scalar("SELECT COUNT(*) FROM villas WHERE status='review' AND deleted_at IS NULL"),
            'upcoming'=>(int)db()->scalar("SELECT COUNT(*) FROM reservations WHERE check_out>=CURDATE() AND status IN ('dp','paid')"),
            'submissions'=>(int)db()->scalar("SELECT COUNT(*) FROM partner_submissions WHERE status='pending'"),
            'wa_30'=>(int)db()->scalar("SELECT COUNT(*) FROM analytics_events WHERE event_name='whatsapp_click' AND created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)"),
            'ota_30'=>(int)db()->scalar("SELECT COUNT(*) FROM analytics_events WHERE event_name='ota_click' AND created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)"),
        ];
        $upcoming = db()->all("SELECT r.*,v.name villa_name,u.name admin_name FROM reservations r JOIN villas v ON v.id=r.villa_id JOIN users u ON u.id=r.created_by WHERE r.check_out>=CURDATE() AND r.status IN ('dp','paid') ORDER BY r.check_in LIMIT 8");
        $topVillas = db()->all("SELECT v.name,v.slug,
            SUM(a.event_name='villa_view') views_count,
            SUM(a.event_name='whatsapp_click') wa_count
            FROM villas v LEFT JOIN analytics_events a ON a.villa_id=v.id AND a.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)
            WHERE v.deleted_at IS NULL GROUP BY v.id ORDER BY wa_count DESC,views_count DESC LIMIT 6");
        return view('dashboard/admin/home', compact('stats','upcoming','topVillas'));
    }

    public function villas()
    {
        $this->guard();
        $villas = db()->all("SELECT v.*,u.name partner_name,pm.path primary_image,
            (SELECT COUNT(*) FROM reservations r WHERE r.villa_id=v.id AND r.check_out>=CURDATE() AND r.status IN ('dp','paid')) upcoming_count
            FROM villas v LEFT JOIN users u ON u.id=v.partner_id LEFT JOIN villa_media pm ON pm.villa_id=v.id AND pm.media_type='primary' AND pm.is_active=1
            WHERE v.deleted_at IS NULL GROUP BY v.id ORDER BY v.updated_at DESC,v.name");
        return view('dashboard/admin/villas', compact('villas'));
    }

    public function villaForm(?string $id = null)
    {
        $this->guard();
        $villa = $id ? db()->first('SELECT * FROM villas WHERE id=? AND deleted_at IS NULL', [(int)$id]) : null;
        if ($id && !$villa) { flash('error','Unit tidak ditemukan.'); return redirect('/admin/villa'); }
        $facilities = db()->all('SELECT * FROM facilities ORDER BY sort_order,name');
        $categories = db()->all('SELECT * FROM categories ORDER BY sort_order,name');
        $partners = db()->all("SELECT id,name FROM users WHERE role='partner' AND is_active=1 AND deleted_at IS NULL ORDER BY name");
        $admins = db()->all("SELECT id,name,whatsapp FROM users WHERE role IN ('owner','admin') AND is_active=1 AND deleted_at IS NULL ORDER BY name");
        $selectedFacilities = $villa ? array_column(db()->all('SELECT facility_id FROM villa_facilities WHERE villa_id=?',[$villa['id']]),'facility_id') : [];
        $selectedCategories = $villa ? array_column(db()->all('SELECT category_id FROM villa_categories WHERE villa_id=?',[$villa['id']]),'category_id') : [];
        $selectedAdmins = $villa ? array_column(db()->all('SELECT user_id FROM villa_admins WHERE villa_id=?',[$villa['id']]),'user_id') : [];
        $media = $villa ? db()->all('SELECT * FROM villa_media WHERE villa_id=? AND is_active=1 ORDER BY sort_order,id',[$villa['id']]) : [];
        $otas = $villa ? db()->all('SELECT * FROM ota_links WHERE villa_id=? ORDER BY sort_order,id',[$villa['id']]) : [];
        $allVillas = db()->all('SELECT id,name FROM villas WHERE deleted_at IS NULL AND id<>? ORDER BY name',[(int)($villa['id']??0)]);
        $selectedConnections = $villa ? array_map('intval', array_column(db()->all(
            'SELECT CASE WHEN villa_id=? THEN connected_villa_id ELSE villa_id END connected_id FROM unit_connections WHERE (villa_id=? OR connected_villa_id=?) AND is_active=1',
            [$villa['id'],$villa['id'],$villa['id']]
        ),'connected_id')) : [];
        return view('dashboard/admin/villa-form', compact('villa','facilities','categories','partners','admins','selectedFacilities','selectedCategories','selectedAdmins','media','otas','allVillas','selectedConnections'));
    }

    public function villaSave(?string $id = null)
    {
        $this->guard(); Csrf::validate();
        $id = $id ? (int)$id : null;
        $before = $id ? db()->first('SELECT * FROM villas WHERE id=? AND deleted_at IS NULL',[$id]) : null;
        if ($id && !$before) abort(404);
        $name = trim($_POST['name']??'');
        if ($name==='') { flash('error','Nama unit wajib diisi.'); return redirect($id?'/admin/villa/'.$id.'/edit':'/admin/villa/tambah'); }
        $slug = slugify(trim($_POST['slug']??$name));
        $duplicate = db()->first('SELECT id FROM villas WHERE slug=? AND id<>?',[$slug,$id??0]);
        if ($duplicate) $slug .= '-' . substr(bin2hex(random_bytes(3)),0,6);
        $partnerId = ($_POST['ownership_type']??'n2k')==='partner' ? (int)($_POST['partner_id']??0) : null;
        if (($_POST['ownership_type']??'n2k')==='partner' && !$partnerId) { flash('error','Pilih mitra pemilik untuk unit mitra.'); return redirect($id?'/admin/villa/'.$id.'/edit':'/admin/villa/tambah'); }
        $requestedStatus=$_POST['status']??'inactive';
        $validator = \Illuminate\Support\Facades\Validator::make($_POST, [
            'name'=>'required|string|max:180','capacity'=>'required|integer|min:0','bedrooms'=>'nullable|integer|min:0','bathrooms'=>'nullable|integer|min:0',
            'latitude'=>'nullable|numeric|between:-90,90','longitude'=>'nullable|numeric|between:-180,180',
            'status'=>'required|in:draft,active,inactive,review,archived','ownership_type'=>'required|in:n2k,partner',
            'facilities'=>'nullable|array','facilities.*'=>'integer|exists:facilities,id','categories'=>'nullable|array','categories.*'=>'integer|exists:categories,id',
            'admins'=>'nullable|array','admins.*'=>'integer|exists:users,id','connections'=>'nullable|array','connections.*'=>'integer|exists:villas,id',
        ]);
        if ($validator->fails()) { flash('error',$validator->errors()->first()); return back()->withInput(); }
        if ($partnerId && !db()->first("SELECT id FROM users WHERE id=? AND role='partner' AND is_active=1 AND deleted_at IS NULL",[$partnerId])) {
            flash('error','Mitra tidak valid.'); return back()->withInput();
        }
        foreach ($_POST['admins'] ?? [] as $adminId) {
            if (!db()->first("SELECT id FROM users WHERE id=? AND role IN ('owner','admin') AND is_active=1 AND deleted_at IS NULL",[$adminId])) {
                flash('error','Admin penanggung jawab tidak aktif.'); return back()->withInput();
            }
        }
        if($requestedStatus==='active'){
            $hasExistingPrimary=$id?(int)db()->scalar("SELECT COUNT(*) FROM villa_media WHERE villa_id=? AND media_type='primary' AND is_active=1",[$id])>0:false;
            $hasNewPrimary=!empty($_FILES['primary_image']['name']);
            if((int)($_POST['capacity']??0)<1||trim($_POST['latitude']??'')===''||trim($_POST['longitude']??'')===''||empty($_POST['admins'])||(!$hasExistingPrimary&&!$hasNewPrimary)){
                flash('error','Unit aktif wajib memiliki kapasitas, titik peta, foto display, dan minimal satu admin penanggung jawab.');
                return redirect($id?'/admin/villa/'.$id.'/edit':'/admin/villa/tambah');
            }
        }
        $data = [
            $name,$slug,trim($_POST['short_description']??''),trim($_POST['description']??''),(int)($_POST['capacity']??0),(int)($_POST['bedrooms']??0),(int)($_POST['bathrooms']??0),
            trim($_POST['address']??''),trim($_POST['province']??'Jawa Timur'),trim($_POST['city']??'Kota Batu'),trim($_POST['district']??''),trim($_POST['village']??''),
            ($_POST['latitude']??'')!==''?(float)$_POST['latitude']:null,($_POST['longitude']??'')!==''?(float)$_POST['longitude']:null,
            isset($_POST['is_connection'])?1:0,trim($_POST['connection_notes']??''),normalize_external_url($_POST['video_unit_url']??''),normalize_external_url($_POST['video_route_url']??''),
            $_POST['ownership_type']??'n2k',$partnerId,$_POST['status']??'inactive',isset($_POST['is_featured'])?1:0,
        ];
        $uploadedPaths = [];
        try {
        \Illuminate\Support\Facades\DB::transaction(function() use (&$id,$data,$before,&$uploadedPaths) {
        if ($id) {
            db()->execute('UPDATE villas SET name=?,slug=?,short_description=?,description=?,capacity=?,bedrooms=?,bathrooms=?,address=?,province=?,city=?,district=?,village=?,latitude=?,longitude=?,is_connection=?,connection_notes=?,video_unit_url=?,video_route_url=?,ownership_type=?,partner_id=?,status=?,is_featured=?,updated_at=NOW() WHERE id=?', array_merge($data,[$id]));
        } else {
            $id = db()->insert('INSERT INTO villas (name,slug,short_description,description,capacity,bedrooms,bathrooms,address,province,city,district,village,latitude,longitude,is_connection,connection_notes,video_unit_url,video_route_url,ownership_type,partner_id,status,is_featured,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())',$data);
        }

        db()->execute('UPDATE villas SET location_verified=? WHERE id=?',[isset($_POST['location_verified']) && ($_POST['latitude']??'')!=='' && ($_POST['longitude']??'')!=='' ? 1 : 0,$id]);
        db()->execute('DELETE FROM villa_facilities WHERE villa_id=?',[$id]);
        foreach (array_unique(array_map('intval',$_POST['facilities']??[])) as $facilityId) db()->execute('INSERT INTO villa_facilities (villa_id,facility_id) VALUES (?,?)',[$id,$facilityId]);
        db()->execute('DELETE FROM villa_categories WHERE villa_id=?',[$id]);
        foreach (array_unique(array_map('intval',$_POST['categories']??[])) as $categoryId) db()->execute('INSERT INTO villa_categories (villa_id,category_id) VALUES (?,?)',[$id,$categoryId]);
        db()->execute('DELETE FROM villa_admins WHERE villa_id=?',[$id]);
        foreach (array_values(array_unique(array_map('intval',$_POST['admins']??[]))) as $sort=>$adminId) db()->execute('INSERT INTO villa_admins (villa_id,user_id,sort_order,created_at) VALUES (?,?,?,NOW())',[$id,$adminId,$sort]);

        db()->execute('DELETE FROM unit_connections WHERE villa_id=? OR connected_villa_id=?',[$id,$id]);
        foreach (array_values(array_unique(array_filter(array_map('intval',$_POST['connections']??[]),fn($connectionId)=>$connectionId>0 && $connectionId!==$id))) as $connectedId) {
            $first=min($id,$connectedId);$second=max($id,$connectedId);
            db()->execute('INSERT INTO unit_connections (villa_id,connected_villa_id,notes,is_active,created_at) VALUES (?,?,?,1,NOW())',[$first,$second,trim($_POST['connection_notes']??'')]);
        }

        $primary = upload_file('primary_image','villas');
            if ($primary) $uploadedPaths[] = $primary;
            if ($primary) { db()->execute("UPDATE villa_media SET is_active=0 WHERE villa_id=? AND media_type='primary'",[$id]); db()->execute("INSERT INTO villa_media (villa_id,media_type,path,sort_order,is_active,created_at) VALUES (?,'primary',?,0,1,NOW())",[$id,$primary]); }
            $banner = upload_file('banner_image','villas');
            if ($banner) $uploadedPaths[] = $banner;
            if ($banner) { db()->execute("UPDATE villa_media SET is_active=0 WHERE villa_id=? AND media_type='banner'",[$id]); db()->execute("INSERT INTO villa_media (villa_id,media_type,path,sort_order,is_active,created_at) VALUES (?,'banner',?,0,1,NOW())",[$id,$banner]); }
            if (!empty($_FILES['gallery']['name'][0])) {
                foreach ($_FILES['gallery']['name'] as $idx=>$nameFile) {
                    $_FILES['_single_gallery']=['name'=>$nameFile,'type'=>$_FILES['gallery']['type'][$idx],'tmp_name'=>$_FILES['gallery']['tmp_name'][$idx],'error'=>$_FILES['gallery']['error'][$idx],'size'=>$_FILES['gallery']['size'][$idx]];
                    $path=upload_file('_single_gallery','villas');
                    if ($path) $uploadedPaths[] = $path;
                    if ($path) db()->execute("INSERT INTO villa_media (villa_id,media_type,path,sort_order,is_active,created_at) VALUES (?,'gallery',?,100,1,NOW())",[$id,$path]);
                }
                unset($_FILES['_single_gallery']);
            }

        db()->execute('DELETE FROM ota_links WHERE villa_id=?',[$id]);
        foreach (($_POST['ota_name']??[]) as $idx=>$platform) {
            $platform=trim($platform); $link=normalize_external_url($_POST['ota_url'][$idx]??'');
            if ($platform!=='' && $link!=='') db()->execute('INSERT INTO ota_links (villa_id,platform_name,url,sort_order,is_active,created_at,updated_at) VALUES (?,?,?,?,1,NOW(),NOW())',[$id,$platform,$link,$idx]);
        }
        MapService::syncDistances($id);
        Audit::log('villa',$before?'update':'create','villa',$id,$before,db()->first('SELECT * FROM villas WHERE id=?',[$id]));
        });
        } catch (\Throwable $e) { foreach ($uploadedPaths as $path) \Illuminate\Support\Facades\File::delete(public_path('uploads/'.$path)); report($e); flash('error','Data unit gagal disimpan. Periksa data dan foto.'); return redirect($before?'/admin/villa/'.$before['id'].'/edit':'/admin/villa/tambah'); }
        flash('success','Data unit berhasil disimpan.');
        return redirect('/admin/villa/'.$id.'/edit');
    }

    public function villaArchive(string $id)
    {
        $this->guard(); Csrf::validate();
        $before=db()->first('SELECT * FROM villas WHERE id=?',[(int)$id]);
        db()->execute("UPDATE villas SET status='archived',updated_at=NOW() WHERE id=?",[(int)$id]);
        Audit::log('villa','archive','villa',(int)$id,$before,db()->first('SELECT * FROM villas WHERE id=?',[(int)$id]));
        flash('success','Unit dipindahkan ke arsip.'); return redirect('/admin/villa');
    }

    public function mediaDelete(string $id,string $mediaId)
    {
        $this->guard();Csrf::validate();$id=(int)$id;$mediaId=(int)$mediaId;
        $before=db()->first('SELECT * FROM villa_media WHERE id=? AND villa_id=?',[$mediaId,$id]);
        if($before){
            $villa=db()->first('SELECT status FROM villas WHERE id=?',[$id]);
            if($before['media_type']==='primary' && ($villa['status']??'')==='active' && (int)db()->scalar("SELECT COUNT(*) FROM villa_media WHERE villa_id=? AND media_type='primary' AND is_active=1",[$id])<=1){
                flash('error','Foto display terakhir pada unit aktif tidak dapat dihapus. Unggah foto pengganti terlebih dahulu.');return redirect('/admin/villa/'.$id.'/edit');
            }
            db()->execute('UPDATE villa_media SET is_active=0 WHERE id=?',[$mediaId]);Audit::log('villa_media','delete','villa_media',$mediaId,$before,null);flash('success','Foto berhasil dihapus dari tampilan.');
        } else flash('error','Foto tidak ditemukan.');
        return redirect('/admin/villa/'.$id.'/edit');
    }

    public function pricing(string $id)
    {
        $this->guard();
        $villa=db()->first('SELECT * FROM villas WHERE id=?',[(int)$id]);
        if(!$villa){flash('error','Unit tidak ditemukan.');return redirect('/admin/villa');}
        $rule=db()->first('SELECT * FROM pricing_rules WHERE villa_id=?',[(int)$id]);
        $specials=db()->all('SELECT * FROM special_prices WHERE villa_id=? ORDER BY start_date DESC,id DESC',[(int)$id]);
        return view('dashboard/admin/pricing',compact('villa','rule','specials'));
    }

    public function pricingSave(string $id)
    {
        $this->guard(); Csrf::validate(); $id=(int)$id;
        if(!db()->first('SELECT id FROM villas WHERE id=? AND deleted_at IS NULL',[$id])){flash('error','Unit tidak ditemukan.');return redirect('/admin/villa');}
        $before=db()->first('SELECT * FROM pricing_rules WHERE villa_id=?',[$id]);
        $weekendDays=array_values(array_unique(array_filter(array_map('intval',$_POST['weekend_days']??[]),fn($day)=>$day>=1&&$day<=7)));
        $weekdayPrice=($_POST['weekday_price']??'')!==''?(float)$_POST['weekday_price']:null;
        $weekendPrice=($_POST['weekend_price']??'')!==''?(float)$_POST['weekend_price']:null;
        if(($weekdayPrice!==null&&$weekdayPrice<=0)||($weekendPrice!==null&&$weekendPrice<=0)){flash('error','Harga dasar harus lebih dari 0 atau dikosongkan jika belum ditentukan.');return redirect('/admin/villa/'.$id.'/harga');}
        $specialStart = $specialEnd = null; $specialPrice = null;
        $hasAnySpecial=($_POST['special_start']??'')!==''||($_POST['special_end']??'')!==''||($_POST['special_price']??'')!=='';
        if($hasAnySpecial){
            $specialStart=$_POST['special_start']??'';$specialEnd=$_POST['special_end']??'';$specialPrice=(float)($_POST['special_price']??0);
            try { strict_date($specialStart); strict_date($specialEnd); } catch (\Throwable) { flash('error','Tanggal harga khusus tidak valid.'); return redirect('/admin/villa/'.$id.'/harga'); }
            if(!$specialStart||!$specialEnd||$specialEnd<$specialStart||$specialPrice<=0){flash('error','Lengkapi periode harga khusus dengan tanggal valid dan harga lebih dari 0.');return redirect('/admin/villa/'.$id.'/harga');}
        }
        db()->transaction(function() use($id,$weekdayPrice,$weekendPrice,$weekendDays,$hasAnySpecial,$specialStart,$specialEnd,$specialPrice) {
            db()->execute('INSERT INTO pricing_rules (villa_id,weekday_price,weekend_price,weekend_days_json,updated_at) VALUES (?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE weekday_price=VALUES(weekday_price),weekend_price=VALUES(weekend_price),weekend_days_json=VALUES(weekend_days_json),updated_at=NOW()',[$id,$weekdayPrice,$weekendPrice,json_encode($weekendDays)]);
            if ($hasAnySpecial) db()->execute('INSERT INTO special_prices (villa_id,start_date,end_date,price,priority,notes,created_by,created_at,updated_at) VALUES (?,?,?,?,100,?,?,NOW(),NOW())',[$id,$specialStart,$specialEnd,$specialPrice,trim($_POST['special_notes']??''),Auth::id()]);
        });
        Audit::log('pricing','update','villa',$id,$before,db()->first('SELECT * FROM pricing_rules WHERE villa_id=?',[$id]));
        flash('success','Harga berhasil diperbarui.'); return redirect('/admin/villa/'.$id.'/harga');
    }

    public function specialDelete(string $id,string $specialId)
    {
        $this->guard(); Csrf::validate();
        $before=db()->first('SELECT * FROM special_prices WHERE id=? AND villa_id=?',[(int)$specialId,(int)$id]);
        if($before){db()->execute('DELETE FROM special_prices WHERE id=?',[(int)$specialId]);Audit::log('pricing','delete','special_price',(int)$specialId,$before,null);}
        flash('success','Harga khusus dihapus.');return redirect('/admin/villa/'.$id.'/harga');
    }

    public function reservations()
    {
        $this->guard();
        $reservations=db()->all("SELECT r.*,v.name villa_name,u.name admin_name FROM reservations r JOIN villas v ON v.id=r.villa_id JOIN users u ON u.id=r.created_by ORDER BY r.check_in DESC,r.id DESC LIMIT 200");
        $villas=db()->all("SELECT id,name FROM villas WHERE status IN ('active','review') AND deleted_at IS NULL ORDER BY name");
        $blocks=db()->all("SELECT ab.*,v.name villa_name,u.name admin_name FROM availability_blocks ab JOIN villas v ON v.id=ab.villa_id JOIN users u ON u.id=ab.created_by WHERE ab.status='active' ORDER BY ab.start_date DESC");
        return view('dashboard/admin/reservations',compact('reservations','villas','blocks'));
    }

    public function reservationSave()
    {
        $this->guard(); Csrf::validate();
        $data=['villa_id'=>(int)($_POST['villa_id']??0),'check_in'=>$_POST['check_in']??'','check_out'=>$_POST['check_out']??'','source'=>trim($_POST['source']??'WhatsApp'),'status'=>$_POST['status']??'dp','guest_name'=>trim($_POST['guest_name']??''),'guest_phone'=>trim($_POST['guest_phone']??''),'notes'=>trim($_POST['notes']??''),'created_by'=>Auth::id()];
        if(!$data['villa_id']||!in_array($data['status'],['dp','paid'],true)){flash('error','Data reservasi tidak valid.');return redirect('/admin/reservasi');}
        try{$id=(new AvailabilityService())->createReservation($data);Audit::log('reservation','create','reservation',$id,null,$data);flash('success','Reservasi dicatat dan kalender langsung diblokir.');}
        catch(\Throwable $e){flash('error','Reservasi gagal: '.$e->getMessage());}
        return redirect('/admin/reservasi');
    }


    public function reservationMove(string $id)
    {
        $this->guard();Csrf::validate();$id=(int)$id;$before=db()->first('SELECT * FROM reservations WHERE id=?',[$id]);
        if(!$before||$before['status']==='cancelled'){flash('error','Reservasi tidak dapat dipindahkan.');return redirect('/admin/reservasi');}
        $villaId=(int)($_POST['villa_id']??0);$checkIn=$_POST['check_in']??'';$checkOut=$_POST['check_out']??'';
        try{
            db()->transaction(function()use($id,$villaId,$checkIn,$checkOut){
                if(db()->driver()==='mysql'){ $locked=db()->first('SELECT status FROM reservations WHERE id=? FOR UPDATE',[$id]); if(!$locked || $locked['status']==='cancelled') throw new \RuntimeException('Reservasi tidak dapat dipindahkan.'); db()->first('SELECT id FROM villas WHERE id=? FOR UPDATE',[$villaId]);}
                (new AvailabilityService())->assertRangeFree($villaId,$checkIn,$checkOut,$id);
                db()->execute('UPDATE reservations SET villa_id=?,check_in=?,check_out=?,updated_at=NOW() WHERE id=?',[$villaId,$checkIn,$checkOut,$id]);
            });
            Audit::log('reservation','move','reservation',$id,$before,db()->first('SELECT * FROM reservations WHERE id=?',[$id]));flash('success','Reservasi berhasil dipindahkan.');
        }catch(\Throwable $e){flash('error','Pemindahan gagal: '.$e->getMessage());}
        return redirect('/admin/reservasi');
    }

    public function reservationStatus(string $id)
    {
        $this->guard();Csrf::validate();$id=(int)$id;$status=$_POST['status']??'';
        if(!in_array($status,['dp','paid'],true)){flash('error','Status reservasi tidak valid.');return redirect('/admin/reservasi');}
        $before=db()->first('SELECT * FROM reservations WHERE id=?',[$id]);
        if(!$before||$before['status']==='cancelled'){flash('error','Reservasi tidak dapat diperbarui.');return redirect('/admin/reservasi');}
        if (!db()->execute("UPDATE reservations SET status=?,updated_at=NOW() WHERE id=? AND status IN ('dp','paid')",[$status,$id]) && db()->scalar('SELECT status FROM reservations WHERE id=?',[$id])!==$status) { flash('error','Reservasi telah berubah. Muat ulang data.'); return redirect('/admin/reservasi'); }
        Audit::log('reservation','status','reservation',$id,$before,db()->first('SELECT * FROM reservations WHERE id=?',[$id]));
        flash('success','Status reservasi berhasil diperbarui.');return redirect('/admin/reservasi');
    }

    public function reservationCancel(string $id)
    {
        $this->guard();Csrf::validate();$before=db()->first('SELECT * FROM reservations WHERE id=?',[(int)$id]);
        if($before){db()->execute("UPDATE reservations SET status='cancelled',updated_at=NOW() WHERE id=?",[(int)$id]);Audit::log('reservation','cancel','reservation',(int)$id,$before,db()->first('SELECT * FROM reservations WHERE id=?',[(int)$id]));}
        flash('success','Reservasi dibatalkan dan tanggal kembali diperiksa dari data lain.');return redirect('/admin/reservasi');
    }

    public function blockSave()
    {
        $this->guard();Csrf::validate();
        $villaId=(int)($_POST['villa_id']??0);$start=$_POST['start_date']??'';$end=$_POST['end_date']??'';$blockType=$_POST['block_type']??'blocked';
        if(!$villaId||!$start||!$end||$end<=$start||!in_array($blockType,['blocked','maintenance'],true)){flash('error','Data blokir tidak valid.');return redirect('/admin/reservasi');}
        try{
            $id=db()->transaction(function() use ($villaId,$start,$end,$blockType) {
            db()->first('SELECT id FROM villas WHERE id=? FOR UPDATE',[$villaId]);
            (new AvailabilityService())->assertRangeFree($villaId,$start,$end);
            return db()->insert('INSERT INTO availability_blocks (villa_id,start_date,end_date,block_type,notes,status,created_by,created_at,updated_at) VALUES (?,?,?,?,?,\'active\',?,NOW(),NOW())',[$villaId,$start,$end,$blockType,trim($_POST['notes']??''),Auth::id()]); });
            Audit::log('availability','create','availability_block',$id,null,['villa_id'=>$villaId,'start_date'=>$start,'end_date'=>$end,'block_type'=>$blockType]);flash('success','Tanggal berhasil diblokir.');
        }catch(\Throwable $e){flash('error','Blokir gagal: '.$e->getMessage());}
        return redirect('/admin/reservasi');
    }

    public function blockDelete(string $id)
    {
        $this->guard();Csrf::validate();$before=db()->first('SELECT * FROM availability_blocks WHERE id=?',[(int)$id]);
        if($before){db()->execute("UPDATE availability_blocks SET status='cancelled',updated_at=NOW() WHERE id=?",[(int)$id]);Audit::log('availability','cancel','availability_block',(int)$id,$before,null);}
        flash('success','Blokir dibatalkan.');return redirect('/admin/reservasi');
    }

    public function destinations()
    {
        $this->guard();$destinations=db()->all('SELECT * FROM destinations ORDER BY sort_order,name');return view('dashboard/admin/destinations',compact('destinations'));
    }

    public function destinationSave()
    {
        $this->guard();Csrf::validate();$id=(int)($_POST['id']??0);$before=$id?db()->first('SELECT * FROM destinations WHERE id=?',[$id]):null;
        $validator=\Illuminate\Support\Facades\Validator::make($_POST,['name'=>'required|string|max:160','latitude'=>'required|numeric|between:-90,90','longitude'=>'required|numeric|between:-180,180']);
        if($validator->fails()){flash('error',$validator->errors()->first());return redirect('/admin/destinasi');}
        $data=[trim($_POST['name']??''),trim($_POST['category']??''),trim($_POST['address']??''),(float)($_POST['latitude']??0),(float)($_POST['longitude']??0),(int)($_POST['sort_order']??0),isset($_POST['is_active'])?1:0];
        if($data[0]===''){flash('error','Nama destinasi wajib.');return redirect('/admin/destinasi');}
        if($id)db()->execute('UPDATE destinations SET name=?,category=?,address=?,latitude=?,longitude=?,sort_order=?,is_active=?,updated_at=NOW() WHERE id=?',array_merge($data,[$id]));
        else $id=db()->insert('INSERT INTO destinations (name,category,address,latitude,longitude,sort_order,is_active,created_at,updated_at) VALUES (?,?,?,?,?,?,?,NOW(),NOW())',$data);
        foreach(db()->all('SELECT id FROM villas WHERE latitude IS NOT NULL AND longitude IS NOT NULL') as $villa)MapService::syncDistances((int)$villa['id']);
        Audit::log('destination',$before?'update':'create','destination',$id,$before,db()->first('SELECT * FROM destinations WHERE id=?',[$id]));flash('success','Destinasi tersimpan.');return redirect('/admin/destinasi');
    }

    public function users()
    {
        Auth::requireRole('owner');
        $users = db()->all("SELECT * FROM users WHERE deleted_at IS NULL ORDER BY FIELD(role,'owner','admin','partner'),name");
        $ownerCount = (int) db()->scalar("SELECT COUNT(*) FROM users WHERE role='owner' AND deleted_at IS NULL");
        $activeOwnerCount = (int) db()->scalar("SELECT COUNT(*) FROM users WHERE role='owner' AND is_active=1 AND deleted_at IS NULL");

        foreach ($users as &$row) {
            $row['can_toggle_active'] = !($row['role'] === 'owner' && (int) $row['is_active'] === 1 && $activeOwnerCount <= 1);
        }
        unset($row);

        return view('dashboard/admin/users', compact('users', 'ownerCount', 'activeOwnerCount'));
    }

    public function userSave()
    {
        Auth::requireRole('owner');
        Csrf::validate();

        return db()->transaction(function () {
        db()->all("SELECT id FROM users WHERE role='owner' AND deleted_at IS NULL FOR UPDATE");
        $id = (int) ($_POST['id'] ?? 0);
        $before = $id ? db()->first('SELECT * FROM users WHERE id=? AND deleted_at IS NULL', [$id]) : null;
        $email = strtolower(trim($_POST['email'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $role = $_POST['role'] ?? 'admin';
        $whatsapp = preg_replace('/\D+/', '', $_POST['whatsapp'] ?? '');
        $requestedActive = isset($_POST['is_active']) ? 1 : 0;

        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['owner','admin','partner'], true)) {
            flash('error', 'Data pengguna tidak valid.');
            return redirect('/admin/pengguna');
        }

        $duplicate = db()->first('SELECT id FROM users WHERE email=? AND deleted_at IS NULL AND id<>?', [$email, $id]);
        if ($duplicate) {
            flash('error', 'Email sudah digunakan akun lain.');
            return redirect('/admin/pengguna');
        }

        $activeOwnerCount = (int) db()->scalar("SELECT COUNT(*) FROM users WHERE role='owner' AND is_active=1 AND deleted_at IS NULL");
        $isProtectedLastOwner = $before
            && $before['role'] === 'owner'
            && (int) $before['is_active'] === 1
            && $activeOwnerCount <= 1;

        if ($isProtectedLastOwner && ($role !== 'owner' || $requestedActive === 0)) {
            flash('error', 'Owner aktif terakhir tidak dapat dinonaktifkan atau diubah ke role lain. Tambahkan dan aktifkan owner lain terlebih dahulu.');
            return redirect('/admin/pengguna');
        }

        // Owner baru selalu dibuat aktif. Checkbox status baru boleh dipakai setelah
        // setidaknya ada owner aktif lain yang menjaga akses sistem.
        $active = $role === 'owner' && !$before ? 1 : $requestedActive;
        if ($isProtectedLastOwner) $active = 1;

        if ($id) {
            if (!$before) {
                flash('error', 'Pengguna tidak ditemukan.');
                return redirect('/admin/pengguna');
            }

            $params = [$name, $email, $role, $whatsapp, $active];
            $sql = 'UPDATE users SET name=?,email=?,role=?,whatsapp=?,is_active=?,updated_at=NOW()';
            if (!empty($_POST['password'])) {
                $sql .= ',password=?';
                $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE id=?';
            $params[] = $id;
            db()->execute($sql, $params);
        } else {
            if (empty($_POST['password'])) {
                flash('error', 'Kata sandi pengguna baru wajib diisi.');
                return redirect('/admin/pengguna');
            }

            $id = db()->insert(
                'INSERT INTO users (name,email,password,role,whatsapp,is_active,created_at,updated_at) VALUES (?,?,?,?,?,?,NOW(),NOW())',
                [$name, $email, password_hash($_POST['password'], PASSWORD_DEFAULT), $role, $whatsapp, $active]
            );
        }

        if ($before) unset($before['password']);
        Audit::log('user', $before ? 'update' : 'create', 'user', $id, $before, db()->first('SELECT id,name,email,role,whatsapp,is_active FROM users WHERE id=?', [$id]));
        flash('success', 'Pengguna berhasil disimpan.');
        return redirect('/admin/pengguna');
        });
    }

    public function submissions()
    {
        $this->guard();$submissions=db()->all("SELECT ps.*,u.name partner_name,v.name villa_name FROM partner_submissions ps JOIN users u ON u.id=ps.partner_id LEFT JOIN villas v ON v.id=ps.villa_id ORDER BY FIELD(ps.status,'pending','revision','approved','rejected'),ps.created_at DESC");return view('dashboard/admin/submissions',compact('submissions'));
    }

    public function submissionAction(string $id)
    {
        $this->guard();Csrf::validate();$id=(int)$id;$submission=db()->first('SELECT * FROM partner_submissions WHERE id=?',[$id]);
        if(!$submission||!in_array($submission['status'],['pending','revision'],true)){flash('error','Pengajuan tidak dapat diproses.');return redirect('/admin/pengajuan');}
        $action=$_POST['action']??'';$notes=trim($_POST['decision_notes']??'');
        if($action==='revision'){if(!db()->execute("UPDATE partner_submissions SET status='revision',decision_notes=?,reviewed_by=?,reviewed_at=NOW(),updated_at=NOW() WHERE id=? AND status IN ('pending','revision')",[$notes,Auth::id(),$id])) abort(409);Audit::log('partner_submission','revision','partner_submission',$id,$submission,['status'=>'revision']);flash('success','Pengajuan dikembalikan untuk revisi.');return redirect('/admin/pengajuan');}
        if($action==='reject'){
            db()->transaction(function() use ($submission,$notes,$id) {
            if(!db()->execute("UPDATE partner_submissions SET status='rejected',decision_notes=?,reviewed_by=?,reviewed_at=NOW(),updated_at=NOW() WHERE id=? AND status IN ('pending','revision')",[$notes,Auth::id(),$id])) abort(409);
            if($submission['submission_type']==='delete'&&$submission['villa_id'])db()->execute("UPDATE villas SET status=previous_status_before_review,previous_status_before_review=NULL,updated_at=NOW() WHERE id=?",[$submission['villa_id']]);
            });
            Audit::log('partner_submission','reject','partner_submission',$id,$submission,['status'=>'rejected']);flash('success','Pengajuan ditolak.');return redirect('/admin/pengajuan');
        }
        if($action!=='approve'){flash('error','Aksi tidak valid.');return redirect('/admin/pengajuan');}
        $payload=json_decode($submission['payload_json']??'{}',true)?:[];
        db()->transaction(function()use($submission,$payload,$id,$notes){
            $locked=db()->first('SELECT status FROM partner_submissions WHERE id=? FOR UPDATE',[$id]);
            if (!$locked || !in_array($locked['status'],['pending','revision'],true)) abort(409,'Pengajuan sudah diproses.');
            $villaId=$submission['villa_id']?(int)$submission['villa_id']:null;
            if($submission['submission_type']==='new'){
                $name=trim($payload['name']??'Unit Mitra');$slug=slugify($name).'-'.substr(bin2hex(random_bytes(3)),0,6);
                $villaId=db()->insert("INSERT INTO villas (name,slug,short_description,description,capacity,bedrooms,bathrooms,address,province,city,district,village,latitude,longitude,is_connection,connection_notes,video_unit_url,video_route_url,ownership_type,partner_id,status,is_featured,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'partner',?,'inactive',0,NOW(),NOW())",[$name,$slug,$payload['short_description']??'', $payload['description']??'',(int)($payload['capacity']??0),(int)($payload['bedrooms']??0),(int)($payload['bathrooms']??0),$payload['address']??'',$payload['province']??'Jawa Timur',$payload['city']??'Kota Batu',$payload['district']??'',$payload['village']??'',$payload['latitude']??null,$payload['longitude']??null,!empty($payload['is_connection'])?1:0,$payload['connection_notes']??'',$payload['video_unit_url']??'',$payload['video_route_url']??'',$submission['partner_id']]);
            }elseif($submission['submission_type']==='update'&&$villaId){
                $allowed=['name','short_description','description','capacity','bedrooms','bathrooms','address','province','city','district','village','latitude','longitude','is_connection','connection_notes','video_unit_url','video_route_url'];$sets=[];$params=[];
                foreach($allowed as $field)if(array_key_exists($field,$payload)){$sets[]="$field=?";$params[]=$payload[$field];}
                if($sets){$params[]=$villaId;db()->execute('UPDATE villas SET '.implode(',',$sets).',location_verified=0,updated_at=NOW() WHERE id=?',$params);}
            }elseif($submission['submission_type']==='delete'&&$villaId){db()->execute("UPDATE villas SET status='archived',previous_status_before_review=NULL,updated_at=NOW() WHERE id=?",[$villaId]);}
            if($villaId && $submission['submission_type']!=='delete'){
                if(array_key_exists('facility_ids',$payload)){
                    db()->execute('DELETE FROM villa_facilities WHERE villa_id=?',[$villaId]);
                    foreach(array_values(array_unique(array_map('intval',$payload['facility_ids']??[]))) as $facilityId)db()->execute('INSERT INTO villa_facilities (villa_id,facility_id) VALUES (?,?)',[$villaId,$facilityId]);
                }
                if(array_key_exists('category_ids',$payload)){
                    db()->execute('DELETE FROM villa_categories WHERE villa_id=?',[$villaId]);
                    foreach(array_values(array_unique(array_map('intval',$payload['category_ids']??[]))) as $categoryId)db()->execute('INSERT INTO villa_categories (villa_id,category_id) VALUES (?,?)',[$villaId,$categoryId]);
                }
                if(array_key_exists('ota_links',$payload)){
                    db()->execute('DELETE FROM ota_links WHERE villa_id=?',[$villaId]);
                    foreach($payload['ota_links']??[] as $sort=>$ota)if(!empty($ota['platform_name'])&&!empty($ota['url']))db()->execute('INSERT INTO ota_links (villa_id,platform_name,url,sort_order,is_active,created_at,updated_at) VALUES (?,?,?,?,1,NOW(),NOW())',[$villaId,$ota['platform_name'],$ota['url'],$sort]);
                }
                if(!empty($payload['pending_primary_image'])){
                    db()->execute("UPDATE villa_media SET is_active=0 WHERE villa_id=? AND media_type='primary'",[$villaId]);
                    db()->execute("INSERT INTO villa_media (villa_id,media_type,path,sort_order,is_active,created_at) VALUES (?,'primary',?,0,1,NOW())",[$villaId,$payload['pending_primary_image']]);
                }
                if(!empty($payload['pending_banner_image'])){
                    db()->execute("UPDATE villa_media SET is_active=0 WHERE villa_id=? AND media_type='banner'",[$villaId]);
                    db()->execute("INSERT INTO villa_media (villa_id,media_type,path,sort_order,is_active,created_at) VALUES (?,'banner',?,0,1,NOW())",[$villaId,$payload['pending_banner_image']]);
                }
                foreach(array_values(array_filter($payload['pending_gallery_images']??[],fn($path)=>is_string($path)&&$path!=='')) as $sort=>$path){
                    db()->execute("INSERT INTO villa_media (villa_id,media_type,path,sort_order,is_active,created_at) VALUES (?,'gallery',?,?,1,NOW())",[$villaId,$path,100+$sort]);
                }
                MapService::syncDistances($villaId);
            }
            db()->execute("UPDATE partner_submissions SET villa_id=?,status='approved',decision_notes=?,reviewed_by=?,reviewed_at=NOW(),updated_at=NOW() WHERE id=?",[$villaId,$notes,Auth::id(),$id]);
        });
        Audit::log('partner_submission','approve','partner_submission',$id,$submission,['status'=>'approved']);flash('success','Pengajuan disetujui.');return redirect('/admin/pengajuan');
    }

    public function reviews()
    {
        $this->guard();$reviews=db()->all("SELECT r.*,v.name villa_name FROM reviews r JOIN villas v ON v.id=r.villa_id WHERE r.deleted_at IS NULL ORDER BY r.created_at DESC");$tokens=db()->all("SELECT rt.*,v.name villa_name,u.name creator_name FROM review_tokens rt JOIN villas v ON v.id=rt.villa_id JOIN users u ON u.id=rt.created_by ORDER BY rt.created_at DESC LIMIT 100");$villas=db()->all("SELECT id,name FROM villas WHERE deleted_at IS NULL ORDER BY name");return view('dashboard/admin/reviews',compact('reviews','tokens','villas'));
    }

    public function reviewToken()
    {
        $this->guard();Csrf::validate();$villaId=(int)($_POST['villa_id']??0);
        if(!$villaId||!db()->first('SELECT id FROM villas WHERE id=? AND deleted_at IS NULL',[$villaId])){flash('error','Pilih unit yang valid.');return redirect('/admin/ulasan');}
        $token=bin2hex(random_bytes(24));db()->execute('INSERT INTO review_tokens (villa_id,token,created_by,created_at) VALUES (?,?,?,NOW())',[$villaId,$token,Auth::id()]);Audit::log('review','token_create','villa',$villaId);flash('success','Link ulasan dibuat: '.url('/ulasan/'.$token));return redirect('/admin/ulasan');
    }

    public function reviewAction(string $id)
    {
        $this->guard();Csrf::validate();$before=db()->first('SELECT * FROM reviews WHERE id=?',[(int)$id]);$action=$_POST['action']??'hide';
        if($action==='delete')db()->execute('UPDATE reviews SET deleted_at=NOW(),updated_at=NOW() WHERE id=?',[(int)$id]);
        else db()->execute('UPDATE reviews SET is_visible=?,updated_at=NOW() WHERE id=?',[$action==='show'?1:0,(int)$id]);
        Audit::log('review',$action,'review',(int)$id,$before,db()->first('SELECT * FROM reviews WHERE id=?',[(int)$id]));flash('success','Status ulasan diperbarui.');return redirect('/admin/ulasan');
    }

    public function analytics()
    {
        $this->guard();
        $period=$_GET['period']??'30';$days=in_array($period,['7','30','365'],true)?(int)$period:30;
        $villas=db()->all("SELECT v.id,v.name,
            SUM(a.event_name='villa_view') views_count,
            COUNT(DISTINCT CASE WHEN a.event_name='villa_view' THEN a.visitor_token END) unique_visitors,
            SUM(a.event_name='favorite_add') favorite_count,SUM(a.event_name='compare_add') compare_count,SUM(a.event_name='plan_add') plan_count,SUM(a.event_name='whatsapp_click') whatsapp_count,SUM(a.event_name='ota_click') ota_count
            FROM villas v LEFT JOIN analytics_events a ON a.villa_id=v.id AND a.created_at>=DATE_SUB(NOW(),INTERVAL ? DAY) WHERE v.deleted_at IS NULL GROUP BY v.id ORDER BY whatsapp_count DESC,views_count DESC",[$days]);
        $platforms=db()->all("SELECT JSON_UNQUOTE(JSON_EXTRACT(metadata_json,'$.platform')) platform,COUNT(*) clicks FROM analytics_events WHERE event_name='ota_click' AND created_at>=DATE_SUB(NOW(),INTERVAL ? DAY) GROUP BY platform ORDER BY clicks DESC",[$days]);
        $facilitySearches=db()->all("SELECT f.name,COUNT(*) searches FROM analytics_events ae JOIN facilities f ON f.id=CAST(JSON_UNQUOTE(JSON_EXTRACT(ae.metadata_json,'$.facility')) AS UNSIGNED) WHERE ae.event_name='search' AND ae.created_at>=DATE_SUB(NOW(),INTERVAL ? DAY) GROUP BY f.id ORDER BY searches DESC LIMIT 10",[$days]);
        $destinationSearches=db()->all("SELECT d.name,COUNT(*) searches FROM analytics_events ae JOIN destinations d ON d.id=CAST(JSON_UNQUOTE(JSON_EXTRACT(ae.metadata_json,'$.destination')) AS UNSIGNED) WHERE ae.event_name='search' AND ae.created_at>=DATE_SUB(NOW(),INTERVAL ? DAY) GROUP BY d.id ORDER BY searches DESC LIMIT 10",[$days]);
        return view('dashboard/admin/analytics',compact('villas','platforms','facilitySearches','destinationSearches','days'));
    }

    public function audit()
    {
        Auth::requireRole('owner');$logs=db()->all("SELECT al.*,u.name user_name FROM audit_logs al LEFT JOIN users u ON u.id=al.user_id ORDER BY al.created_at DESC LIMIT 300");return view('dashboard/admin/audit',compact('logs'));
    }
    public function masters()
    {
        $this->guard();
        $facilities=db()->all('SELECT * FROM facilities ORDER BY sort_order,name');
        $categories=db()->all('SELECT * FROM categories ORDER BY sort_order,name');
        $contentRows=db()->all('SELECT content_key,content_value FROM site_content ORDER BY content_key');
        $content=[]; foreach($contentRows as $row)$content[$row['content_key']]=$row['content_value'];
        return view('dashboard/admin/masters',compact('facilities','categories','content'));
    }

    public function masterSave()
    {
        $this->guard();Csrf::validate();$entity=$_POST['entity']??'';$id=(int)($_POST['id']??0);
        if($entity==='facility'){
            $before=$id?db()->first('SELECT * FROM facilities WHERE id=?',[$id]):null;$name=trim($_POST['name']??'');
            if($name===''){flash('error','Nama fasilitas wajib diisi.');return redirect('/admin/master');}
            if($id)db()->execute('UPDATE facilities SET name=?,icon=?,sort_order=?,updated_at=NOW() WHERE id=?',[$name,trim($_POST['icon']??''),(int)($_POST['sort_order']??0),$id]);
            else $id=db()->insert('INSERT INTO facilities (name,icon,sort_order,created_at,updated_at) VALUES (?,?,?,NOW(),NOW())',[$name,trim($_POST['icon']??''),(int)($_POST['sort_order']??0)]);
            Audit::log('master','save','facility',$id,$before,db()->first('SELECT * FROM facilities WHERE id=?',[$id]));
        }elseif($entity==='category'){
            $before=$id?db()->first('SELECT * FROM categories WHERE id=?',[$id]):null;$name=trim($_POST['name']??'');
            if($name===''){flash('error','Nama kategori wajib diisi.');return redirect('/admin/master');}
            $slug=slugify(trim($_POST['slug']??$name));
            if($id)db()->execute('UPDATE categories SET name=?,slug=?,description=?,sort_order=?,updated_at=NOW() WHERE id=?',[$name,$slug,trim($_POST['description']??''),(int)($_POST['sort_order']??0),$id]);
            else $id=db()->insert('INSERT INTO categories (name,slug,description,sort_order,created_at,updated_at) VALUES (?,?,?,?,NOW(),NOW())',[$name,$slug,trim($_POST['description']??''),(int)($_POST['sort_order']??0)]);
            Audit::log('master','save','category',$id,$before,db()->first('SELECT * FROM categories WHERE id=?',[$id]));
        }else{flash('error','Jenis master data tidak valid.');return redirect('/admin/master');}
        flash('success','Master data berhasil disimpan.');return redirect('/admin/master');
    }

    public function contentSave()
    {
        $this->guard();Csrf::validate();
        foreach(['hero_title','hero_subtitle','about_title','about_text','payment_notice'] as $key){
            if(!array_key_exists($key,$_POST))continue;
            db()->execute('INSERT INTO site_content (content_key,content_value,updated_by,updated_at) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE content_value=VALUES(content_value),updated_by=VALUES(updated_by),updated_at=NOW()',[$key,trim($_POST[$key]),Auth::id()]);
        }
        Audit::log('content','update','site_content',null,null,['keys'=>array_keys($_POST)]);flash('success','Konten website diperbarui.');return redirect('/admin/master');
    }

}
