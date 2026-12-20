@extends('layouts.dashboard')
@section('content')
<?php $pageTitle='Dashboard Mitra'; ?>
<div class="dashboard-grid">
  <div class="metric-card"><small>Unit Saya</small><strong><?= $stats['units'] ?></strong></div>
  <div class="metric-card"><small>Pengajuan Diproses</small><strong><?= $stats['pending'] ?></strong></div>
  <div class="metric-card"><small>View 30 Hari</small><strong><?= $stats['views'] ?></strong></div>
  <div class="metric-card"><small>Klik WhatsApp 30 Hari</small><strong><?= $stats['whatsapp'] ?></strong></div>
</div>
<div class="section-head" style="margin-top:24px"><div><h2>Unit Milik Mitra</h2><p>Perubahan unit tidak langsung tampil sebelum disetujui admin N2K.</p></div><a class="btn btn-primary" href="<?= url('/mitra/pengajuan/tambah') ?>">Ajukan Unit Baru</a></div>
<div class="villa-grid"><?php foreach($units as $villa): ?><article class="villa-card"><img data-n2k-image loading="lazy" decoding="async" src="<?= upload_url($villa['primary_image']??null) ?>" alt="<?= e($villa['name']) ?>" style="width:100%;aspect-ratio:4/3;object-fit:cover"><div class="villa-body"><h3><?= e($villa['name']) ?></h3><span class="badge <?= e($villa['status']) ?>"><?= e(human_status($villa['status'])) ?></span><div class="action-group" style="margin-top:14px"><a class="btn btn-outline btn-sm" href="<?= url('/mitra/unit/'.$villa['id'].'/ajukan-perubahan') ?>">Ajukan Perubahan</a><form method="post" action="<?= url('/mitra/unit/'.$villa['id'].'/ajukan-penghapusan') ?>"><?= csrf_field() ?><input type="hidden" name="reason" value="Diajukan dari dashboard mitra"><button class="btn btn-danger btn-sm" data-confirm="Ajukan penghapusan unit? Unit akan menjadi Sementara Tidak Tersedia sampai diputuskan admin.">Ajukan Penghapusan</button></form></div></div></article><?php endforeach; ?><?php if(!$units): ?><div class="empty-state"><h3>Belum ada unit</h3><p>Ajukan unit baru agar dapat diperiksa oleh admin N2K.</p></div><?php endif; ?></div>
<div class="table-card" style="margin-top:24px"><div class="table-card-head"><h3>Pengajuan Terbaru</h3><a href="<?= url('/mitra/pengajuan') ?>">Lihat Semua</a></div><div class="table-wrap"><table class="data-table"><thead><tr><th>Jenis</th><th>Status</th><th>Tanggal</th><th>Catatan</th></tr></thead><tbody><?php foreach($submissions as $s): ?><tr><td><?= e(human_status($s['submission_type'])) ?></td><td><span class="badge <?= e($s['status']) ?>"><?= e(human_status($s['status'])) ?></span></td><td><?= date_id($s['created_at']) ?></td><td><?= e($s['decision_notes']??'-') ?></td></tr><?php endforeach; ?></tbody></table></div></div>

@endsection
