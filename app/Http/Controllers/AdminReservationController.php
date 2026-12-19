<?php
namespace App\Http\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Services\AvailabilityService;

final class AdminReservationController
{
    public function reservations()
    {
        Auth::requireRole(['owner','admin']);
        $reservations=db()->all("SELECT r.*,v.name villa_name,u.name admin_name FROM reservations r JOIN villas v ON v.id=r.villa_id JOIN users u ON u.id=r.created_by ORDER BY r.check_in DESC,r.id DESC LIMIT 200");
        $villas=db()->all("SELECT id,name FROM villas WHERE status IN ('active','review') AND deleted_at IS NULL ORDER BY name");
        $blocks=db()->all("SELECT ab.*,v.name villa_name,u.name admin_name FROM availability_blocks ab JOIN villas v ON v.id=ab.villa_id JOIN users u ON u.id=ab.created_by WHERE ab.status='active' ORDER BY ab.start_date DESC");
        return view('dashboard/admin/reservations',compact('reservations','villas','blocks'));
    }

    public function reservationSave()
    {
        Auth::requireRole(['owner','admin']); Csrf::validate();
        $data=['villa_id'=>(int)($_POST['villa_id']??0),'check_in'=>$_POST['check_in']??'','check_out'=>$_POST['check_out']??'','source'=>trim($_POST['source']??'WhatsApp'),'status'=>$_POST['status']??'dp','guest_name'=>trim($_POST['guest_name']??''),'guest_phone'=>trim($_POST['guest_phone']??''),'notes'=>trim($_POST['notes']??''),'created_by'=>Auth::id()];
        if(!$data['villa_id']||!in_array($data['status'],['dp','paid'],true)){flash('error','Data reservasi tidak valid.');return redirect('/admin/reservasi');}
        try{$id=(new AvailabilityService())->createReservation($data);Audit::log('reservation','create','reservation',$id,null,$data);flash('success','Reservasi dicatat dan kalender langsung diblokir.');}
        catch(\Throwable $e){flash('error','Reservasi gagal: '.$e->getMessage());}
        return redirect('/admin/reservasi');
    }

    public function reservationMove(string $id)
    {
        Auth::requireRole(['owner','admin']);Csrf::validate();$id=(int)$id;$before=db()->first('SELECT * FROM reservations WHERE id=?',[$id]);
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
        Auth::requireRole(['owner','admin']);Csrf::validate();$id=(int)$id;$status=$_POST['status']??'';
        if(!in_array($status,['dp','paid'],true)){flash('error','Status reservasi tidak valid.');return redirect('/admin/reservasi');}
        $before=db()->first('SELECT * FROM reservations WHERE id=?',[$id]);
        if(!$before||$before['status']==='cancelled'){flash('error','Reservasi tidak dapat diperbarui.');return redirect('/admin/reservasi');}
        if (!db()->execute("UPDATE reservations SET status=?,updated_at=NOW() WHERE id=? AND status IN ('dp','paid')",[$status,$id]) && db()->scalar('SELECT status FROM reservations WHERE id=?',[$id])!==$status) { flash('error','Reservasi telah berubah. Muat ulang data.'); return redirect('/admin/reservasi'); }
        Audit::log('reservation','status','reservation',$id,$before,db()->first('SELECT * FROM reservations WHERE id=?',[$id]));
        flash('success','Status reservasi berhasil diperbarui.');return redirect('/admin/reservasi');
    }

    public function reservationCancel(string $id)
    {
        Auth::requireRole(['owner','admin']);Csrf::validate();$before=db()->first('SELECT * FROM reservations WHERE id=?',[(int)$id]);
        if($before){db()->execute("UPDATE reservations SET status='cancelled',updated_at=NOW() WHERE id=?",[(int)$id]);Audit::log('reservation','cancel','reservation',(int)$id,$before,db()->first('SELECT * FROM reservations WHERE id=?',[(int)$id]));}
        flash('success','Reservasi dibatalkan dan tanggal kembali diperiksa dari data lain.');return redirect('/admin/reservasi');
    }

    public function blockSave()
    {
        Auth::requireRole(['owner','admin']);Csrf::validate();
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
        Auth::requireRole(['owner','admin']);Csrf::validate();$before=db()->first('SELECT * FROM availability_blocks WHERE id=?',[(int)$id]);
        if($before){db()->execute("UPDATE availability_blocks SET status='cancelled',updated_at=NOW() WHERE id=?",[(int)$id]);Audit::log('availability','cancel','availability_block',(int)$id,$before,null);}
        flash('success','Blokir dibatalkan.');return redirect('/admin/reservasi');
    }
}
