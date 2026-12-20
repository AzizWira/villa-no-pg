@extends('layouts.public')
@section('content')
<?php $pageTitle='Peta Seluruh Unit N2K'; ?>
<section class="map-page">
  <aside class="map-sidebar">
    <span class="eyebrow">Peta unit</span>
    <h1 style="margin:.4rem 0">Villa N2K di Kota Batu</h1>
    <p class="muted">Klik pin lokasi pada peta atau daftar unit untuk membuka detail. Destinasi wisata dan lokasi penting ditampilkan dengan warna berbeda.</p>
    <div class="map-legend">
      <span><i class="legend-dot villa"></i> Villa N2K</span>
      <span><i class="legend-dot tourism"></i> Destinasi wisata</span>
      <span><i class="legend-dot landmark"></i> Lokasi penting lain</span>
    </div>
    <div class="form-group"><input class="form-control" data-map-search placeholder="Cari nama unit"></div>
    <div class="map-list" data-map-list>
      <?php foreach($villas as $villa): ?>
        <a class="map-list-card" href="<?= url('/villa/'.$villa['slug']) ?>" data-map-item="<?= e(strtolower($villa['name'])) ?>">
          <img data-n2k-image loading="lazy" decoding="async" src="<?= upload_url($villa['primary_image']??null) ?>" alt="<?= e($villa['name']) ?>">
          <div>
            <h4><?= e($villa['name']) ?></h4><?php if(str_starts_with($villa['primary_image']??'','villas/illustration/')): ?><small class="muted">Foto ilustrasi</small><?php endif; ?>
            <p><?= (int)$villa['capacity'] ? (int)$villa['capacity'].' tamu' : 'Konfirmasi admin' ?> · <?= e($villa['nearest_destination']??'Kota Batu') ?></p>
            <span class="badge <?= e($villa['status']) ?>"><?= e($villa['status']==='review'?'Sementara Tidak Tersedia':'Tersedia') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </aside>
  <div id="villa-map" class="map-canvas map-loading"></div>
</section>
<script>
document.addEventListener('DOMContentLoaded',()=>{
  const mapNode=document.querySelector('#villa-map');
  if(!window.L){
    mapNode.classList.remove('map-loading');
    mapNode.innerHTML='<div class="empty-state"><h3>Peta gagal dimuat</h3><p>Periksa koneksi internet lalu muat ulang halaman.</p></div>';
    return;
  }

  const villas=<?= json_encode(array_map(fn($v)=>array_merge($v,[
      'image_url'=>upload_url($v['primary_image']??null),
      'detail_url'=>url('/villa/'.$v['slug'])
  ]),$villas),JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
  const destinations=<?= json_encode($destinations,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
  const map=L.map('villa-map').setView([-7.875,112.525],13);
  window.N2KLoading.mapTiles(map,L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap contributors'}));
  const bounds=[];

  const groupedVillas=new Map();
  villas.forEach(v=>{
    const lat=Number(v.latitude),lng=Number(v.longitude);
    if(!Number.isFinite(lat)||!Number.isFinite(lng))return;
    const key=`${lat},${lng}`;
    if(!groupedVillas.has(key))groupedVillas.set(key,{lat,lng,units:[]});
    groupedVillas.get(key).units.push(v);
  });
  groupedVillas.forEach(({lat,lng,units})=>{
    bounds.push([lat,lng]);
    const color=units.some(v=>v.status==='active')?'#f21f2d':'#b36b00';
    const names=units.map(v=>v.name).join(', ');
    const popup=units.map(v=>`<div class="map-popup"><img data-n2k-image loading="lazy" decoding="async" src="${v.image_url}" alt=""><h4>${N2KEscape(v.name)}</h4>${v.image_url.includes('/villas/illustration/')?'<small>Foto ilustrasi</small>':''}<p>${v.capacity?`${v.capacity} tamu`:"Kapasitas: konfirmasi admin"} · ${N2KEscape(v.nearest_destination||'Kota Batu')}</p>${Number(v.location_verified)?'':'<p>Titik perkiraan, konfirmasi lokasi ke admin.</p>'}<a class="btn btn-primary btn-sm" href="${v.detail_url}">Lihat Detail</a></div>`).join('<hr>');
    L.marker([lat,lng],{icon:window.N2KMapPin(color,'villa'),title:names,alt:names}).addTo(map).bindPopup(popup,{maxHeight:320});
  });

  destinations.forEach(d=>{
    const lat=Number(d.latitude),lng=Number(d.longitude);if(!Number.isFinite(lat)||!Number.isFinite(lng))return;
    bounds.push([lat,lng]);
    const tourism=String(d.category||'').toLowerCase().includes('wisata');
    const color=tourism?'#1769d2':'#ff7a1a';
    const popup=`<div class="map-popup destination-popup"><span class="map-popup-type">${tourism?'Destinasi wisata':'Lokasi penting'}</span><h4>${N2KEscape(d.name)}</h4><p>${N2KEscape(d.address||d.category||'Kota Batu')}</p><a class="btn btn-outline btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(lat+','+lng)}">Buka di Maps</a></div>`;
    L.marker([lat,lng],{icon:window.N2KMapPin(color,tourism?'tourism':'landmark'),title:d.name,alt:d.name}).addTo(map).bindPopup(popup);
  });

  if(bounds.length>1)map.fitBounds(bounds,{padding:[35,35],maxZoom:14});
  else if(bounds.length===1)map.setView(bounds[0],15);

  document.querySelector('[data-map-search]').oninput=e=>{
    const q=e.target.value.toLowerCase();
    document.querySelectorAll('[data-map-item]').forEach(x=>x.classList.toggle('hidden',!x.dataset.mapItem.includes(q)));
  };
});
</script>
@endsection
