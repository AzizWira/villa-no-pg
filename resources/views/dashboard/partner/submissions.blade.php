@extends('layouts.dashboard')
@section('content')
<?php $pageTitle='Pengajuan Unit Mitra'; ?>
<div class="section-head"><div><h2>Riwayat Pengajuan</h2><p>Pengajuan baru, perubahan, dan penghapusan harus diperiksa admin N2K.</p></div><a class="btn btn-primary" href="<?= url('/mitra/pengajuan/tambah') ?>">Ajukan Unit Baru</a></div>
<div class="table-card"><div class="table-wrap"><table class="data-table"><thead><tr><th>Unit</th><th>Jenis</th><th>Status</th><th>Diajukan</th><th>Catatan Admin</th></tr></thead><tbody><?php foreach($submissions as $s): ?><tr><td><?= e($s['villa_name']??'Unit baru') ?></td><td><?= e(human_status($s['submission_type'])) ?></td><td><span class="badge <?= e($s['status']) ?>"><?= e(human_status($s['status'])) ?></span></td><td><?= date_id($s['created_at'],true) ?></td><td><?= e($s['decision_notes']??'-') ?></td></tr><?php endforeach; ?><?php if(!$submissions): ?><tr><td colspan="5" class="muted">Belum ada pengajuan.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="section-head" style="margin-top:24px"><div><h2>Unit yang Dapat Diajukan Perubahan</h2></div></div><div class="action-group"><?php foreach($units as $unit): ?><a class="btn btn-outline" href="<?= url('/mitra/unit/'.$unit['id'].'/ajukan-perubahan') ?>"><?= e($unit['name']) ?></a><?php endforeach; ?></div>

@endsection
