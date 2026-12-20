<?php
namespace App\Http\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Services\MapService;

final class AdminMasterController
{
    public function destinations()
    {
        Auth::requireRole(['owner','admin']);$destinations=db()->all('SELECT * FROM destinations WHERE deleted_at IS NULL ORDER BY sort_order,name');return view('dashboard/admin/destinations',compact('destinations'));
    }

    public function destinationSave()
    {
        Auth::requireRole(['owner','admin']);Csrf::validate();$id=(int)($_POST['id']??0);$before=$id?db()->first('SELECT * FROM destinations WHERE id=? AND deleted_at IS NULL',[$id]):null;
        if($id && !$before){flash('error','Destinasi tidak ditemukan.');return redirect('/admin/destinasi');}
        $validator=\Illuminate\Support\Facades\Validator::make($_POST,['name'=>'required|string|max:160','latitude'=>'required|numeric|between:-90,90','longitude'=>'required|numeric|between:-180,180']);
        if($validator->fails()){flash('error',$validator->errors()->first());return redirect('/admin/destinasi');}
        $data=[trim($_POST['name']??''),trim($_POST['category']??''),trim($_POST['address']??''),(float)($_POST['latitude']??0),(float)($_POST['longitude']??0),(int)($_POST['sort_order']??0),isset($_POST['is_active'])?1:0];
        if($data[0]===''){flash('error','Nama destinasi wajib.');return redirect('/admin/destinasi');}
        if($id)db()->execute('UPDATE destinations SET name=?,category=?,address=?,latitude=?,longitude=?,sort_order=?,is_active=?,updated_at=NOW() WHERE id=?',array_merge($data,[$id]));
        else $id=db()->insert('INSERT INTO destinations (name,category,address,latitude,longitude,sort_order,is_active,created_at,updated_at) VALUES (?,?,?,?,?,?,?,NOW(),NOW())',$data);
        foreach(db()->all('SELECT id FROM villas WHERE latitude IS NOT NULL AND longitude IS NOT NULL') as $villa)MapService::syncDistances((int)$villa['id']);
        Audit::log('destination',$before?'update':'create','destination',$id,$before,db()->first('SELECT * FROM destinations WHERE id=?',[$id]));flash('success','Destinasi tersimpan.');return redirect('/admin/destinasi');
    }

    public function masters()
    {
        Auth::requireRole(['owner','admin']);
        $facilities=db()->all('SELECT * FROM facilities ORDER BY sort_order,name');
        $categories=db()->all('SELECT * FROM categories ORDER BY sort_order,name');
        $contentRows=db()->all('SELECT content_key,content_value FROM site_content ORDER BY content_key');
        $content=[]; foreach($contentRows as $row)$content[$row['content_key']]=$row['content_value'];
        return view('dashboard/admin/masters',compact('facilities','categories','content'));
    }

    public function masterSave()
    {
        Auth::requireRole(['owner','admin']);Csrf::validate();$entity=$_POST['entity']??'';$id=(int)($_POST['id']??0);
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

    public function destinationDelete(string $id)
    {
        Auth::requireRole(['owner','admin']);
        Csrf::validate();
        $id = (int) $id;
        db()->transaction(function () use ($id) {
            $before = db()->first('SELECT * FROM destinations WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$id]);
            if (!$before) { flash('error','Destinasi tidak ditemukan.'); return; }
            db()->execute('UPDATE destinations SET is_active=0, deleted_at=NOW(), updated_at=NOW() WHERE id=?', [$id]);
            db()->execute('DELETE FROM villa_destination_distances WHERE destination_id=?', [$id]);
            Audit::log('destination','delete','destination',$id,$before,null);
            flash('success','Destinasi berhasil dihapus.');
        });
        return redirect('/admin/destinasi');
    }

    public function masterDelete(string $entity, string $id)
    {
        Auth::requireRole(['owner','admin']);
        Csrf::validate();
        $table = match ($entity) {
            'facility' => 'facilities',
            'category' => 'categories',
            default => abort(404),
        };
        $id = (int) $id;
        db()->transaction(function () use ($table,$entity,$id) {
            $before = db()->first("SELECT * FROM $table WHERE id=? FOR UPDATE", [$id]);
            if (!$before) { flash('error','Data tidak ditemukan.'); return; }
            db()->execute("DELETE FROM $table WHERE id=?", [$id]);
            Audit::log('master','delete',$entity,$id,$before,null);
            flash('success','Master data berhasil dihapus.');
        });
        return redirect('/admin/master');
    }

    public function contentSave()
    {
        Auth::requireRole(['owner','admin']);Csrf::validate();
        foreach(['hero_title','hero_subtitle','about_title','about_text','payment_notice'] as $key){
            if(!array_key_exists($key,$_POST))continue;
            db()->execute('INSERT INTO site_content (content_key,content_value,updated_by,updated_at) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE content_value=VALUES(content_value),updated_by=VALUES(updated_by),updated_at=NOW()',[$key,trim($_POST[$key]),Auth::id()]);
        }
        Audit::log('content','update','site_content',null,null,['keys'=>array_keys($_POST)]);flash('success','Konten website diperbarui.');return redirect('/admin/master');
    }
}
