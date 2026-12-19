@extends('layouts.dashboard')
@section('content')
<?php $pageTitle='Ringkasan Operasional'; ?>
<div class="dashboard-grid">
<?php foreach([['Unit Aktif',$stats['active_villas']],['Unit Ditinjau',$stats['review_villas']],['Reservasi Mendatang',$stats['upcoming']],['Pengajuan Mitra',$stats['submissions']],['Klik WhatsApp 30 Hari',$stats['wa_30']],['Klik OTA 30 Hari',$stats['ota_30']]] as [$label,$value]): ?><div class="metric-card"><small><?= e($label) ?></small><strong><?= number_format($value,0,',','.') ?></strong></div><?php endforeach; ?>
</div>
<div class="dashboard-columns">
  <section class="table-card"><div class="table-card-head"><h3>Reservasi Mendatang</h3><a class="btn btn-outline btn-sm" href="<?= url('/admin/reservasi') ?>">Kelola</a></div><div class="table-wrap"><table class="data-table"><thead><tr><th>Unit</th><th>Periode</th><th>Status</th><th>Admin</th></tr></thead><tbody><?php foreach($upcoming as $row): ?><tr><td><strong><?= e($row['villa_name']) ?></strong><small class="muted" style="display:block"><?= e($row['source']) ?></small></td><td><?= date_id($row['check_in']) ?><br><small>sampai <?= date_id($row['check_out']) ?></small></td><td><span class="badge <?= e($row['status']) ?>"><?= e(human_status($row['status'])) ?></span></td><td><?= e($row['admin_name']) ?></td></tr><?php endforeach; ?><?php if(!$upcoming): ?><tr><td colspan="4" class="muted">Belum ada reservasi mendatang.</td></tr><?php endif; ?></tbody></table></div></section>
  <section class="form-card"><div class="table-card-head" style="padding:0 0 14px"><h3>Performa 30 Hari</h3><a href="<?= url('/admin/analitik') ?>">Detail</a></div><?php $max=max(1,...array_map(fn($x)=>(int)$x['views_count'],$topVillas));foreach($topVillas as $row): ?><div class="chart-bar"><span><?= e($row['name']) ?></span><div class="bar-track"><div class="bar-fill" style="width:<?= min(100,((int)$row['views_count']/$max)*100) ?>%"></div></div><strong><?= (int)$row['wa_count'] ?> WA</strong></div><?php endforeach; ?></section>
</div>

@endsection
