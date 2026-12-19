@extends('layouts.dashboard')
@section('content')
<?php $pageTitle='Audit Log'; ?>
<div class="section-head"><div><h2>Riwayat Perubahan</h2><p>Catatan siapa, kapan, dan data apa yang berubah pada modul penting.</p></div></div>
<div class="table-card"><div class="table-wrap"><table class="data-table"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Modul</th><th>Aksi</th><th>Objek</th><th>Sebelum</th><th>Sesudah</th></tr></thead><tbody><?php foreach($logs as $l): ?><tr><td><?= date_id($l['created_at'],true) ?></td><td><?= e($l['user_name']??'Sistem') ?></td><td><?= e($l['module']) ?></td><td><?= e($l['action']) ?></td><td><?= e($l['object_type'].' #'.$l['object_id']) ?></td><td><pre class="audit-json"><?= e($l['before_json']) ?></pre></td><td><pre class="audit-json"><?= e($l['after_json']) ?></pre></td></tr><?php endforeach; ?></tbody></table></div></div>

@endsection
