<?php
namespace App\Http\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;

final class AdminPricingController
{
    public function pricing(string $id)
    {
        Auth::requireRole(['owner','admin']);
        $villa=db()->first('SELECT * FROM villas WHERE id=? AND deleted_at IS NULL',[(int)$id]);
        if(!$villa){flash('error','Unit tidak ditemukan.');return redirect('/admin/villa');}
        $rule=db()->first('SELECT * FROM pricing_rules WHERE villa_id=?',[(int)$id]);
        $specials=db()->all('SELECT * FROM special_prices WHERE villa_id=? ORDER BY start_date DESC,id DESC',[(int)$id]);
        return view('dashboard/admin/pricing',compact('villa','rule','specials'));
    }

    public function pricingSave(string $id)
    {
        Auth::requireRole(['owner','admin']); Csrf::validate(); $id=(int)$id;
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
        Auth::requireRole(['owner','admin']); Csrf::validate();
        $before=db()->first('SELECT * FROM special_prices WHERE id=? AND villa_id=?',[(int)$specialId,(int)$id]);
        if($before){db()->execute('DELETE FROM special_prices WHERE id=?',[(int)$specialId]);Audit::log('pricing','delete','special_price',(int)$specialId,$before,null);}
        flash('success','Harga khusus dihapus.');return redirect('/admin/villa/'.$id.'/harga');
    }
}
