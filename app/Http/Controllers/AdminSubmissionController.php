<?php
namespace App\Http\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Services\MapService;
use App\Services\VillaDeletionService;

final class AdminSubmissionController
{
    public function submissions()
    {
        Auth::requireRole(['owner','admin']);$submissions=db()->all("SELECT ps.*,u.name partner_name,v.name villa_name FROM partner_submissions ps JOIN users u ON u.id=ps.partner_id LEFT JOIN villas v ON v.id=ps.villa_id ORDER BY FIELD(ps.status,'pending','revision','approved','rejected'),ps.created_at DESC");return view('dashboard/admin/submissions',compact('submissions'));
    }

    public function submissionAction(string $id)
    {
        Auth::requireRole(['owner','admin']);Csrf::validate();$id=(int)$id;$submission=db()->first('SELECT * FROM partner_submissions WHERE id=?',[$id]);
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
        try { db()->transaction(function()use($submission,$payload,$id,$notes){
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
            }elseif($submission['submission_type']==='delete'&&$villaId){(new VillaDeletionService())->delete($villaId,$id);}
            if($villaId && $submission['submission_type']!=='delete'){
                if(array_key_exists('is_connection',$payload) && empty($payload['is_connection'])){
                    db()->execute('DELETE FROM unit_connections WHERE villa_id=? OR connected_villa_id=?',[$villaId,$villaId]);
                    db()->execute("UPDATE villas SET connection_notes='' WHERE id=?",[$villaId]);
                }
                if(array_key_exists('facility_ids',$payload)){
                    db()->execute('DELETE FROM villa_facilities WHERE villa_id=?',[$villaId]);
                    foreach(array_values(array_unique(array_map('intval',$payload['facility_ids']??[]))) as $facilityId)if(db()->first('SELECT id FROM facilities WHERE id=?',[$facilityId]))db()->execute('INSERT INTO villa_facilities (villa_id,facility_id) VALUES (?,?)',[$villaId,$facilityId]);
                }
                if(array_key_exists('category_ids',$payload)){
                    db()->execute('DELETE FROM villa_categories WHERE villa_id=?',[$villaId]);
                    foreach(array_values(array_unique(array_map('intval',$payload['category_ids']??[]))) as $categoryId)if(db()->first('SELECT id FROM categories WHERE id=?',[$categoryId]))db()->execute('INSERT INTO villa_categories (villa_id,category_id) VALUES (?,?)',[$villaId,$categoryId]);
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
        }); } catch (\DomainException $e) { flash('error',$e->getMessage()); return redirect('/admin/pengajuan'); }
        Audit::log('partner_submission','approve','partner_submission',$id,$submission,['status'=>'approved']);flash('success','Pengajuan disetujui.');return redirect('/admin/pengajuan');
    }
}
