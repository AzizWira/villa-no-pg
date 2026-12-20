<?php
namespace App\Http\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;

final class PartnerController
{
    private function guard()
    {
        Auth::requireRole('partner');
    }

    public function dashboard()
    {
        $this->guard();
        $partnerId=Auth::id();
        $stats=[
            'units'=>(int)db()->scalar('SELECT COUNT(*) FROM villas WHERE partner_id=? AND deleted_at IS NULL',[$partnerId]),
            'pending'=>(int)db()->scalar("SELECT COUNT(*) FROM partner_submissions WHERE partner_id=? AND status IN ('pending','revision')",[$partnerId]),
            'views'=>(int)db()->scalar("SELECT COUNT(*) FROM analytics_events ae JOIN villas v ON v.id=ae.villa_id WHERE v.partner_id=? AND ae.event_name='villa_view' AND ae.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)",[$partnerId]),
            'whatsapp'=>(int)db()->scalar("SELECT COUNT(*) FROM analytics_events ae JOIN villas v ON v.id=ae.villa_id WHERE v.partner_id=? AND ae.event_name='whatsapp_click' AND ae.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)",[$partnerId]),
        ];
        $units=db()->all("SELECT v.*,pm.path primary_image FROM villas v LEFT JOIN villa_media pm ON pm.villa_id=v.id AND pm.media_type='primary' AND pm.is_active=1 WHERE v.partner_id=? AND v.deleted_at IS NULL GROUP BY v.id ORDER BY v.updated_at DESC",[$partnerId]);
        $submissions=db()->all('SELECT * FROM partner_submissions WHERE partner_id=? ORDER BY created_at DESC LIMIT 8',[$partnerId]);
        return view('dashboard/partner/home',compact('stats','units','submissions'));
    }

    public function submissions()
    {
        $this->guard();$submissions=db()->all("SELECT ps.*,v.name villa_name FROM partner_submissions ps LEFT JOIN villas v ON v.id=ps.villa_id WHERE ps.partner_id=? ORDER BY ps.created_at DESC",[Auth::id()]);$units=db()->all('SELECT id,name,status FROM villas WHERE partner_id=? AND deleted_at IS NULL ORDER BY name',[Auth::id()]);return view('dashboard/partner/submissions',compact('submissions','units'));
    }

    public function form(?string $villaId=null)
    {
        $this->guard();$villa=$villaId?db()->first('SELECT * FROM villas WHERE id=? AND partner_id=? AND deleted_at IS NULL',[(int)$villaId,Auth::id()]):null;
        if($villaId&&!$villa){flash('error','Unit mitra tidak ditemukan.');return redirect('/mitra/pengajuan');}
        $facilities=db()->all('SELECT * FROM facilities ORDER BY sort_order,name');
        $categories=db()->all('SELECT * FROM categories ORDER BY sort_order,name');
        $selectedFacilities=$villa?array_column(db()->all('SELECT facility_id FROM villa_facilities WHERE villa_id=?',[$villa['id']]),'facility_id'):[];
        $selectedCategories=$villa?array_column(db()->all('SELECT category_id FROM villa_categories WHERE villa_id=?',[$villa['id']]),'category_id'):[];
        $otas=$villa?db()->all('SELECT * FROM ota_links WHERE villa_id=? AND is_active=1 ORDER BY sort_order,id',[$villa['id']]):[];
        return view('dashboard/partner/form',compact('villa','facilities','categories','selectedFacilities','selectedCategories','otas'));
    }

    public function save(?string $villaId=null)
    {
        $this->guard();Csrf::validate();$partnerId=Auth::id();$villa=$villaId?db()->first('SELECT * FROM villas WHERE id=? AND partner_id=? AND deleted_at IS NULL',[(int)$villaId,$partnerId]):null;
        if($villaId&&!$villa){flash('error','Unit tidak valid.');return redirect('/mitra/pengajuan');}
        $coordinateValidator=\Illuminate\Support\Facades\Validator::make($_POST,[
            'latitude'=>'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude'=>'nullable|required_with:latitude|numeric|between:-180,180',
        ]);
        if($coordinateValidator->fails()){flash('error','Koordinat lokasi tidak valid. Isi latitude dan longitude dengan angka yang sesuai.');return redirect($villa?'/mitra/unit/'.$villa['id'].'/ajukan-perubahan':'/mitra/pengajuan/tambah');}
        $payload=[
            'name'=>trim($_POST['name']??''),'short_description'=>trim($_POST['short_description']??''),'description'=>trim($_POST['description']??''),
            'capacity'=>(int)($_POST['capacity']??0),'bedrooms'=>(int)($_POST['bedrooms']??0),'bathrooms'=>(int)($_POST['bathrooms']??0),
            'address'=>trim($_POST['address']??''),'province'=>trim($_POST['province']??'Jawa Timur'),'city'=>trim($_POST['city']??'Kota Batu'),'district'=>trim($_POST['district']??''),'village'=>trim($_POST['village']??''),
            'latitude'=>($_POST['latitude']??'')!==''?(float)$_POST['latitude']:null,'longitude'=>($_POST['longitude']??'')!==''?(float)$_POST['longitude']:null,
            'is_connection'=>isset($_POST['is_connection'])?1:0,'connection_notes'=>isset($_POST['is_connection'])?trim($_POST['connection_notes']??''):'','video_unit_url'=>normalize_external_url($_POST['video_unit_url']??''),'video_route_url'=>normalize_external_url($_POST['video_route_url']??''),
            'facility_ids'=>array_values(array_unique(array_map('intval',$_POST['facilities']??[]))),
            'category_ids'=>array_values(array_unique(array_map('intval',$_POST['categories']??[]))),
            'ota_links'=>array_values(array_filter(array_map(function($name,$url){$name=trim((string)$name);$url=normalize_external_url((string)$url);return $name&&$url?['platform_name'=>$name,'url'=>$url]:null;},$_POST['ota_name']??[],$_POST['ota_url']??[]))),
        ];
        if($payload['name']===''||$payload['capacity']<1){flash('error','Nama dan kapasitas unit wajib diisi.');return redirect($villa?'/mitra/unit/'.$villa['id'].'/ajukan-perubahan':'/mitra/pengajuan/tambah');}
        try{
            if(!empty($_FILES['primary_image']['name']))$payload['pending_primary_image']=upload_file('primary_image','villas');
            if(!empty($_FILES['banner_image']['name']))$payload['pending_banner_image']=upload_file('banner_image','villas');
            if(!empty($_FILES['gallery']['name'][0])){
                $payload['pending_gallery_images']=[];
                foreach($_FILES['gallery']['name'] as $idx=>$nameFile){
                    $_FILES['_partner_gallery']=['name'=>$nameFile,'type'=>$_FILES['gallery']['type'][$idx],'tmp_name'=>$_FILES['gallery']['tmp_name'][$idx],'error'=>$_FILES['gallery']['error'][$idx],'size'=>$_FILES['gallery']['size'][$idx]];
                    $path=upload_file('_partner_gallery','villas');
                    if($path)$payload['pending_gallery_images'][]=$path;
                }
                unset($_FILES['_partner_gallery']);
            }
        }catch(\Throwable $e){flash('error','Foto gagal diunggah: '.$e->getMessage());return redirect($villa?'/mitra/unit/'.$villa['id'].'/ajukan-perubahan':'/mitra/pengajuan/tambah');}
        $type=$villa?'update':'new';$id=db()->insert("INSERT INTO partner_submissions (partner_id,villa_id,submission_type,status,payload_json,created_at,updated_at) VALUES (?,?,?,'pending',?,NOW(),NOW())",[$partnerId,$villa['id']??null,$type,json_encode($payload,JSON_UNESCAPED_UNICODE)]);
        Audit::log('partner_submission','create','partner_submission',$id,null,['type'=>$type,'villa_id'=>$villa['id']??null]);flash('success','Pengajuan berhasil dikirim dan menunggu persetujuan admin.');return redirect('/mitra/pengajuan');
    }

    public function deleteRequest(string $villaId)
    {
        $this->guard();Csrf::validate();$villa=db()->first('SELECT * FROM villas WHERE id=? AND partner_id=? AND deleted_at IS NULL',[(int)$villaId,Auth::id()]);
        if(!$villa){flash('error','Unit tidak ditemukan.');return redirect('/mitra/pengajuan');}
        $existing=db()->first("SELECT id FROM partner_submissions WHERE villa_id=? AND submission_type='delete' AND status IN ('pending','revision')",[(int)$villaId]);
        if($existing){flash('error','Pengajuan penghapusan masih diproses.');return redirect('/mitra/pengajuan');}
        db()->transaction(function()use($villa){
            db()->first('SELECT id FROM villas WHERE id=? FOR UPDATE',[$villa['id']]);
            if (db()->first("SELECT id FROM partner_submissions WHERE villa_id=? AND submission_type='delete' AND status IN ('pending','revision')",[$villa['id']])) abort(409);
            db()->execute('UPDATE villas SET previous_status_before_review=status,status=\'review\',updated_at=NOW() WHERE id=?',[$villa['id']]);
            db()->execute("INSERT INTO partner_submissions (partner_id,villa_id,submission_type,status,payload_json,created_at,updated_at) VALUES (?,?,'delete','pending',?,NOW(),NOW())",[Auth::id(),$villa['id'],json_encode(['reason'=>trim($_POST['reason']??'')],JSON_UNESCAPED_UNICODE)]);
        });
        Audit::log('partner_submission','delete_request','villa',(int)$villaId);
        flash('success','Pengajuan penghapusan dikirim. Unit sekarang tampil sebagai Sementara Tidak Tersedia.');return redirect('/mitra/pengajuan');
    }

    public function stats()
    {
        $this->guard();$days=(int)($_GET['days']??30);if(!in_array($days,[7,30,365],true))$days=30;
        $report=(new \App\Services\AnalyticsService())->overview($days,Auth::id());
        $units=db()->all("SELECT v.id,v.name,
          SUM(a.event_name='villa_view') views_count,COUNT(DISTINCT CASE WHEN a.event_name='villa_view' THEN a.visitor_token END) unique_visitors,SUM(a.event_name='favorite_add') favorite_count,SUM(a.event_name='compare_add') compare_count,SUM(a.event_name='plan_add') plan_count,SUM(a.event_name='whatsapp_click') whatsapp_count,SUM(a.event_name='ota_click') ota_count,
          COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.villa_id=v.id AND r.is_visible=1 AND r.deleted_at IS NULL),0) rating_avg,
          (SELECT COUNT(*) FROM reviews r WHERE r.villa_id=v.id AND r.is_visible=1 AND r.deleted_at IS NULL) review_count
          FROM villas v LEFT JOIN analytics_events a ON a.villa_id=v.id AND a.created_at BETWEEN ? AND ?
          WHERE v.partner_id=? AND v.deleted_at IS NULL GROUP BY v.id ORDER BY whatsapp_count DESC,views_count DESC",[$report['from'],$report['to'],Auth::id()]);
        return view('dashboard/partner/stats',compact('units','days','report'));
    }
}
