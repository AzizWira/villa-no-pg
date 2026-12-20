@extends('layouts.public')
@section('content')
<?php $pageTitle='Bandingkan Villa N2K'; ?>
<section class="page-head"><div class="container"><span class="eyebrow">Perbandingan unit</span><h1>Bandingkan Villa</h1><p>Lihat kapasitas, kamar, harga, rating, dan fasilitas secara berdampingan.</p></div></section>
<section class="section-sm"><div class="container">
<?php if(!$villas): ?><div class="empty-state"><h3>Belum ada unit untuk dibandingkan</h3><p>Tambahkan maksimal empat unit dari halaman katalog.</p><a class="btn btn-primary" href="<?= url('/villa') ?>">Buka Katalog</a></div>
<?php else: ?><div class="compare-wrap"><table class="compare-table"><tbody>
<tr><th>Unit</th><?php foreach($villas as $villa): ?><td><img data-n2k-image loading="lazy" decoding="async" src="<?= upload_url($villa['primary_image']??null) ?>" style="width:100%;height:150px;object-fit:cover;border-radius:12px" alt="<?= e($villa['name']) ?>"><?php if(str_starts_with($villa['primary_image']??'','villas/illustration/')): ?><small class="muted">Foto ilustrasi</small><?php endif; ?><h3><?= e($villa['name']) ?></h3><a class="btn btn-primary btn-sm" href="<?= url('/villa/'.$villa['slug']) ?>">Lihat Detail</a></td><?php endforeach; ?></tr>
<tr><th>Kapasitas</th><?php foreach($villas as $villa): ?><td><?= (int)$villa['capacity'] ? (int)$villa['capacity'].' orang' : 'Konfirmasi admin' ?></td><?php endforeach; ?></tr>
<tr><th>Kamar</th><?php foreach($villas as $villa): ?><td><?= (int)$villa['bedrooms'] ? (int)$villa['bedrooms'].' kamar tidur' : 'Konfirmasi admin' ?> · <?= (int)$villa['bathrooms'] ? (int)$villa['bathrooms'].' kamar mandi' : 'Konfirmasi admin' ?></td><?php endforeach; ?></tr>
<tr><th>Harga mulai</th><?php foreach($villas as $villa): ?><td><?= !empty($villa['starting_price'])&&$villa['starting_price']<999999999?money($villa['starting_price']).'/malam':'Belum ditentukan' ?></td><?php endforeach; ?></tr>
<tr><th>Rating</th><?php foreach($villas as $villa): ?><td>★ <?= number_format((float)$villa['rating_avg'],1) ?></td><?php endforeach; ?></tr>
<tr><th>Connection</th><?php foreach($villas as $villa): ?><td><?= $villa['is_connection']?'Tersedia':'Tidak' ?></td><?php endforeach; ?></tr>
<tr><th>Fasilitas</th><?php foreach($villas as $villa): ?><td><?php foreach($villa['facilities'] as $f): ?><span class="badge" style="margin:2px"><?= e($f['name']) ?></span><?php endforeach; ?></td><?php endforeach; ?></tr>
<tr><th>Rencana</th><?php foreach($villas as $villa): ?><td><button class="btn btn-outline btn-sm" onclick="const p=N2KStore.plan();if(!p.some(x=>Number(x.villa_id)===<?= (int)$villa['id'] ?>)){p.push({villa_id:<?= (int)$villa['id'] ?>,check_in:'',check_out:'',guests:1,notes:''});N2KStore.setPlan(p);N2KTrack('plan_add',<?= (int)$villa['id'] ?>);this.textContent='Ditambahkan';this.disabled=true}">Tambah ke Rencana</button></td><?php endforeach; ?></tr>
</tbody></table></div><?php endif; ?>
</div></section>

@endsection
