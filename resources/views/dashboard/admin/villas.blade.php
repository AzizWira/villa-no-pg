@extends('layouts.dashboard')
@section('content')
<?php $pageTitle='Kelola Unit Villa'; ?>
<div class="section-head"><div><h2>Unit N2K</h2><p>Kelola data publik, kepemilikan, admin penanggung jawab, harga, dan status unit.</p></div><a class="btn btn-primary" href="<?= url('/admin/villa/tambah') ?>">Tambah Unit</a></div>
<div class="table-card"><div class="table-wrap"><table class="data-table"><thead><tr><th>Unit</th><th>Kepemilikan</th><th>Kapasitas</th><th>Status</th><th>Reservasi</th><th>Diperbarui</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($villas as $villa): ?><tr><td><div style="display:flex;align-items:center;gap:10px"><img class="thumb" src="<?= upload_url($villa['primary_image']??null) ?>" alt=""><div><strong><?= e($villa['name']) ?></strong><small class="muted" style="display:block"><?= e($villa['city']) ?></small></div></div></td><td><?= $villa['ownership_type']==='partner'?'Mitra: '.e($villa['partner_name']):'N2K / Owner' ?></td><td><?= (int)$villa['capacity'] ?> tamu</td><td><span class="badge <?= e($villa['status']) ?>"><?= e(human_status($villa['status'])) ?></span></td><td><?= (int)$villa['upcoming_count'] ?> mendatang</td><td><?= date_id($villa['updated_at']) ?></td><td><div class="action-group"><a class="btn btn-outline btn-sm" href="<?= url('/admin/villa/'.$villa['id'].'/edit') ?>">Edit</a><a class="btn btn-outline btn-sm" href="<?= url('/admin/villa/'.$villa['id'].'/harga') ?>">Harga</a><form method="post" action="<?= url('/admin/villa/'.$villa['id'].'/arsip') ?>"><?= csrf_field() ?><button class="btn btn-danger btn-sm" data-confirm="Arsipkan unit ini?">Arsip</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div></div>

@endsection
