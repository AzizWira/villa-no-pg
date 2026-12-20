@extends('layouts.dashboard')
@section('content')
<?php $pageTitle='Analitik Customer'; ?>
<div class="section-head"><div><h2>Analitik Portal</h2><p>Klik WhatsApp berarti customer diarahkan ke WhatsApp, bukan jumlah chat, order, atau transaksi.</p></div><div class="action-group"><a class="btn <?= $days===7?'btn-primary':'btn-outline' ?> btn-sm" href="?period=7">7 Hari</a><a class="btn <?= $days===30?'btn-primary':'btn-outline' ?> btn-sm" href="?period=30">30 Hari</a><a class="btn <?= $days===365?'btn-primary':'btn-outline' ?> btn-sm" href="?period=365">1 Tahun</a></div></div>
@include('dashboard.components.analytics-overview',['chartUnits'=>$villas])
<div class="analytics-grid analytics-secondary">
    @include('dashboard.components.analytics-bars',['title'=>'Platform eksternal','subtitle'=>'Jumlah klik menuju platform pemesanan.','rows'=>collect($platforms)->map(fn($item)=>['label'=>$item['platform']?:'Lainnya','value'=>$item['clicks']])->all(),'color'=>'violet'])
    @include('dashboard.components.analytics-bars',['title'=>'Fasilitas paling sering dicari','rows'=>collect($facilitySearches)->map(fn($item)=>['label'=>$item['name'],'value'=>$item['searches']])->all(),'color'=>'green'])
    @include('dashboard.components.analytics-bars',['title'=>'Destinasi paling sering dicari','rows'=>collect($destinationSearches)->map(fn($item)=>['label'=>$item['name'],'value'=>$item['searches']])->all(),'color'=>'blue'])
</div>
<div class="table-card analytics-table"><div class="table-card-head"><h3>Rincian performa per unit</h3></div><div class="table-wrap"><table class="data-table"><thead><tr><th>Unit</th><th>Dilihat</th><th>Pengunjung unik*</th><th>Favorit</th><th>Bandingkan</th><th>Rencana</th><th>WhatsApp</th><th>Proxy minat</th><th>OTA</th></tr></thead><tbody><?php foreach($villas as $v): $rate=(int)$v['views_count']>0?((int)$v['whatsapp_count']/(int)$v['views_count']*100):0; ?><tr><td><strong><?= e($v['name']) ?></strong></td><td><?= (int)$v['views_count'] ?></td><td><?= (int)$v['unique_visitors'] ?></td><td><?= (int)$v['favorite_count'] ?></td><td><?= (int)$v['compare_count'] ?></td><td><?= (int)$v['plan_count'] ?></td><td><?= (int)$v['whatsapp_count'] ?></td><td><?= number_format($rate,1) ?>%</td><td><?= (int)$v['ota_count'] ?></td></tr><?php endforeach; ?></tbody></table></div><div style="padding:10px 16px" class="muted">*Perkiraan berdasarkan token browser, bukan identitas customer.</div></div>

@endsection
