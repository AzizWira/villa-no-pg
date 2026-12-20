<?php
namespace App\Http\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Services\MapService;
use App\Services\VillaDeletionService;

final class AdminVillaController
{
    public function villas()
    {
        Auth::requireRole(['owner','admin']);
        $villas = db()->all("SELECT v.*,u.name partner_name,pm.path primary_image,
            (SELECT COUNT(*) FROM reservations r WHERE r.villa_id=v.id AND r.check_out>=CURDATE() AND r.status IN ('dp','paid')) upcoming_count
            FROM villas v LEFT JOIN users u ON u.id=v.partner_id LEFT JOIN villa_media pm ON pm.villa_id=v.id AND pm.media_type='primary' AND pm.is_active=1
            WHERE v.deleted_at IS NULL GROUP BY v.id ORDER BY v.updated_at DESC,v.name");
        return view('dashboard/admin/villas', compact('villas'));
    }

    public function villaForm(?string $id = null)
    {
        Auth::requireRole(['owner','admin']);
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
        Auth::requireRole(['owner','admin']); Csrf::validate();
        $id = $id ? (int)$id : null;
        $before = $id ? db()->first('SELECT * FROM villas WHERE id=? AND deleted_at IS NULL',[$id]) : null;
        if ($id && !$before) abort(404);
        $requestedStatus = $_POST['status'] ?? 'inactive';
        $isActive = $requestedStatus === 'active';
        $validator = \Illuminate\Support\Facades\Validator::make($_POST, [
            'name'=>'required|string|max:180','capacity'=>'required|integer|min:'.($isActive ? 1 : 0),'bedrooms'=>'nullable|integer|min:0','bathrooms'=>'nullable|integer|min:0',
            'latitude'=>'nullable|required_if:status,active|required_with:longitude|numeric|between:-90,90','longitude'=>'nullable|required_if:status,active|required_with:latitude|numeric|between:-180,180',
            'status'=>'required|in:draft,active,inactive,review,archived','ownership_type'=>'required|in:n2k,partner',
            'partner_id'=>'nullable|required_if:ownership_type,partner|integer',
            'facilities'=>'nullable|array','facilities.*'=>'integer|exists:facilities,id','categories'=>'nullable|array','categories.*'=>'integer|exists:categories,id',
            'admins'=>$isActive?'required|array|min:1':'nullable|array','admins.*'=>'integer|exists:users,id','is_connection'=>'sometimes|in:1','connections'=>'nullable|array','connections.*'=>'integer|exists:villas,id',
        ], [
            'name.required'=>'Nama unit wajib diisi.', 'capacity.required'=>'Kapasitas wajib diisi.', 'capacity.min'=>'Unit aktif wajib memiliki kapasitas minimal 1 tamu.',
            'latitude.required_if'=>'Latitude wajib diisi untuk unit aktif.', 'longitude.required_if'=>'Longitude wajib diisi untuk unit aktif.',
            'latitude.required_with'=>'Latitude wajib diisi bersama longitude.', 'longitude.required_with'=>'Longitude wajib diisi bersama latitude.',
            'latitude.numeric'=>'Latitude harus berupa angka.', 'longitude.numeric'=>'Longitude harus berupa angka.',
            'latitude.between'=>'Latitude harus antara -90 dan 90.', 'longitude.between'=>'Longitude harus antara -180 dan 180.',
            'partner_id.required_if'=>'Pilih mitra pemilik untuk unit mitra.', 'admins.required'=>'Pilih minimal satu admin penanggung jawab aktif.', 'admins.min'=>'Pilih minimal satu admin penanggung jawab aktif.',
        ]);
        $hasExistingPrimary = $id && db()->scalar("SELECT COUNT(*) FROM villa_media WHERE villa_id=? AND media_type='primary' AND is_active=1",[$id]) > 0;
        $hasNewPrimary = !empty($_FILES['primary_image']['name']);
        $validator->after(function ($validator) use ($isActive,$hasExistingPrimary,$hasNewPrimary) {
            if ($isActive && !$hasExistingPrimary && !$hasNewPrimary) $validator->errors()->add('primary_image','Unggah minimal satu foto display untuk unit aktif.');
        });
        if ($validator->fails()) { flash('error','Periksa kembali field yang ditandai.'); return back()->withErrors($validator)->withInput($_POST); }
        $name = trim($_POST['name']);
        $slug = slugify(trim($_POST['slug']??$name));
        $duplicate = db()->first('SELECT id FROM villas WHERE slug=? AND id<>?',[$slug,$id??0]);
        if ($duplicate) $slug .= '-' . substr(bin2hex(random_bytes(3)),0,6);
        $partnerId = ($_POST['ownership_type']??'n2k')==='partner' ? (int)($_POST['partner_id']??0) : null;
        $connectionEnabled = isset($_POST['is_connection']);
        $connections = array_values(array_unique(array_map('intval', $_POST['connections'] ?? [])));
        $fieldErrors = [];
        if (!$connectionEnabled && $connections) $fieldErrors['connections']='Aktifkan Unit dapat connection sebelum memilih relasi.';
        foreach ($connections as $connectedId) {
            if ($connectedId === $id || !db()->first('SELECT id FROM villas WHERE id=? AND deleted_at IS NULL', [$connectedId])) $fieldErrors['connections']='Unit connection tidak valid.';
        }
        $connectionNotes = $connectionEnabled ? trim($_POST['connection_notes'] ?? '') : '';
        if ($partnerId && !db()->first("SELECT id FROM users WHERE id=? AND role='partner' AND is_active=1 AND deleted_at IS NULL",[$partnerId])) $fieldErrors['partner_id']='Mitra tidak valid.';
        foreach ($_POST['admins'] ?? [] as $adminId) {
            if (!db()->first("SELECT id FROM users WHERE id=? AND role IN ('owner','admin') AND is_active=1 AND deleted_at IS NULL",[$adminId])) $fieldErrors['admins']='Admin penanggung jawab tidak aktif.';
        }
        $photoValidator = \Illuminate\Support\Facades\Validator::make(request()->allFiles(), [
            'primary_image'=>'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'banner_image'=>'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'gallery'=>'nullable|array', 'gallery.*'=>'file|mimes:jpg,jpeg,png,webp|max:5120',
        ], ['*.mimes'=>'Foto harus berformat JPG, PNG, atau WebP.', '*.max'=>'Ukuran foto maksimal 5 MB.']);
        foreach ($photoValidator->errors()->getMessages() as $field=>$messages) $fieldErrors[$field]=$messages[0];
        if ($fieldErrors) { flash('error','Periksa kembali field yang ditandai.'); return back()->withErrors($fieldErrors)->withInput($_POST); }
        $data = [
            $name,$slug,trim($_POST['short_description']??''),trim($_POST['description']??''),(int)($_POST['capacity']??0),(int)($_POST['bedrooms']??0),(int)($_POST['bathrooms']??0),
            trim($_POST['address']??''),trim($_POST['province']??'Jawa Timur'),trim($_POST['city']??'Kota Batu'),trim($_POST['district']??''),trim($_POST['village']??''),
            ($_POST['latitude']??'')!==''?(float)$_POST['latitude']:null,($_POST['longitude']??'')!==''?(float)$_POST['longitude']:null,
            $connectionEnabled?1:0,$connectionNotes,normalize_external_url($_POST['video_unit_url']??''),normalize_external_url($_POST['video_route_url']??''),
            $_POST['ownership_type']??'n2k',$partnerId,$_POST['status']??'inactive',isset($_POST['is_featured'])?1:0,
        ];
        $uploadedPaths = [];
        try {
        \Illuminate\Support\Facades\DB::transaction(function() use (&$id,$data,$before,&$uploadedPaths,$connections,$connectionNotes) {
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
        foreach ($connections as $connectedId) {
            if (!db()->first('SELECT id FROM villas WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$connectedId])) {
                throw new \DomainException('Unit connection tidak valid.');
            }
            $first=min($id,$connectedId);$second=max($id,$connectedId);
            db()->execute('INSERT INTO unit_connections (villa_id,connected_villa_id,notes,is_active,created_at) VALUES (?,?,?,1,NOW())',[$first,$second,$connectionNotes]);
            db()->execute('UPDATE villas SET is_connection=1,updated_at=NOW() WHERE id=? AND is_connection=0',[$connectedId]);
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
        Auth::requireRole(['owner','admin']); Csrf::validate();
        $before=db()->first('SELECT * FROM villas WHERE id=?',[(int)$id]);
        db()->execute("UPDATE villas SET status='archived',updated_at=NOW() WHERE id=? AND deleted_at IS NULL",[(int)$id]);
        Audit::log('villa','archive','villa',(int)$id,$before,db()->first('SELECT * FROM villas WHERE id=?',[(int)$id]));
        flash('success','Unit dipindahkan ke arsip.'); return redirect('/admin/villa');
    }

    public function villaDelete(string $id)
    {
        Auth::requireRole(['owner','admin']);
        Csrf::validate();
        $id = (int) $id;
        try {
            (new VillaDeletionService())->delete($id);
            flash('success','Unit berhasil dihapus.');
        } catch (\DomainException $e) {
            flash('error',$e->getMessage());
        }
        return redirect('/admin/villa');
    }

    public function mediaDelete(string $id,string $mediaId)
    {
        Auth::requireRole(['owner','admin']);Csrf::validate();$id=(int)$id;$mediaId=(int)$mediaId;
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
}
