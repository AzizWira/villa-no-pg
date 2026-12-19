<?php
namespace App\Http\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;

final class AdminReviewController
{
    public function reviews()
    {
        Auth::requireRole(['owner','admin']);$reviews=db()->all("SELECT r.*,v.name villa_name FROM reviews r JOIN villas v ON v.id=r.villa_id WHERE r.deleted_at IS NULL ORDER BY r.created_at DESC");$tokens=db()->all("SELECT rt.*,v.name villa_name,u.name creator_name FROM review_tokens rt JOIN villas v ON v.id=rt.villa_id JOIN users u ON u.id=rt.created_by ORDER BY rt.created_at DESC LIMIT 100");$villas=db()->all("SELECT id,name FROM villas WHERE deleted_at IS NULL ORDER BY name");return view('dashboard/admin/reviews',compact('reviews','tokens','villas'));
    }

    public function reviewToken()
    {
        Auth::requireRole(['owner','admin']);Csrf::validate();$villaId=(int)($_POST['villa_id']??0);
        if(!$villaId||!db()->first('SELECT id FROM villas WHERE id=? AND deleted_at IS NULL',[$villaId])){flash('error','Pilih unit yang valid.');return redirect('/admin/ulasan');}
        $token=bin2hex(random_bytes(24));db()->execute('INSERT INTO review_tokens (villa_id,token,created_by,created_at) VALUES (?,?,?,NOW())',[$villaId,$token,Auth::id()]);Audit::log('review','token_create','villa',$villaId);flash('success','Link ulasan dibuat: '.url('/ulasan/'.$token));return redirect('/admin/ulasan');
    }

    public function reviewAction(string $id)
    {
        Auth::requireRole(['owner','admin']);Csrf::validate();$before=db()->first('SELECT * FROM reviews WHERE id=?',[(int)$id]);$action=$_POST['action']??'hide';
        if($action==='delete')db()->execute('UPDATE reviews SET deleted_at=NOW(),updated_at=NOW() WHERE id=?',[(int)$id]);
        else db()->execute('UPDATE reviews SET is_visible=?,updated_at=NOW() WHERE id=?',[$action==='show'?1:0,(int)$id]);
        Audit::log('review',$action,'review',(int)$id,$before,db()->first('SELECT * FROM reviews WHERE id=?',[(int)$id]));flash('success','Status ulasan diperbarui.');return redirect('/admin/ulasan');
    }
}
