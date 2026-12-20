@extends('layouts.public')
@section('content')
<?php
$pageTitle=$villa['name'].' — N2K Villa';
$primary=array_values(array_filter($villa['media'],fn($m)=>$m['media_type']==='primary'))[0]['path']??null;
$banner=array_values(array_filter($villa['media'],fn($m)=>$m['media_type']==='banner'))[0]['path']??$primary;
$gallery=array_values(array_filter($villa['media'],fn($m)=>$m['media_type']==='gallery'));
$isAvailable=$villa['status']==='active';
$isIllustration=fn($path)=>str_starts_with($path??'', 'villas/illustration/') || str_starts_with($path??'', 'villas/gallery-');
?>
<section class="detail-hero"><img data-n2k-image fetchpriority="high" decoding="async" src="<?= upload_url($banner) ?>" alt="<?= e(($isIllustration($banner)?'Foto ilustrasi - ':'').$villa['name']) ?>"><div class="container detail-hero-content"><span class="eyebrow">Villa N2K Kota Batu</span><?php if($isIllustration($banner)): ?><span class="hero-photo-illustration">Foto ilustrasi</span><?php endif; ?><h1><?= e($villa['name']) ?></h1><p><?= e($villa['short_description']) ?></p><div class="villa-meta"><span><?= (int)$villa['capacity'] ? (int)$villa['capacity'].' tamu' : 'Konfirmasi admin' ?></span><span><?= (int)$villa['bedrooms'] ? (int)$villa['bedrooms'].' kamar' : 'Konfirmasi admin' ?></span><span><?= (int)$villa['bathrooms'] ? (int)$villa['bathrooms'].' kamar mandi' : 'Konfirmasi admin' ?></span><span>★ <?= number_format((float)$villa['rating_avg'],1) ?> (<?= (int)$villa['rating_count'] ?> ulasan)</span></div></div></section>
<section class="section-sm"><div class="container detail-grid">
  <div class="detail-main">
    <?php if(!$isAvailable): ?><div class="alert warning"><strong>Sementara Tidak Tersedia.</strong> Unit sedang melalui proses peninjauan dan tidak dapat ditambahkan ke Rencana Menginap.</div><?php endif; ?>
    <div class="panel"><div class="quick-meta"><div><strong><?= (int)$villa['capacity'] ?: '—' ?></strong><span>Kapasitas tamu</span></div><div><strong><?= (int)$villa['bedrooms'] ?: '—' ?></strong><span>Kamar tidur</span></div><div><strong><?= (int)$villa['bathrooms'] ?: '—' ?></strong><span>Kamar mandi</span></div><div><strong>14.00</strong><span>Check-in</span></div></div></div>
    <div class="panel"><h2>Tentang Unit</h2><p><?= nl2br(e($villa['description'])) ?></p><?php if($villa['is_connection']): ?><div class="status-note"><strong>Connection Villa.</strong> <?= e($villa['connection_notes']) ?></div><?php endif; ?><?php if($villa['connections']): ?><div style="margin-top:16px"><strong>Dapat terhubung dengan:</strong><div class="action-group" style="margin-top:8px"><?php foreach($villa['connections'] as $connection): ?><a class="btn btn-outline btn-sm" href="<?= url('/villa/'.$connection['slug']) ?>"><?= e($connection['name']) ?></a><?php endforeach; ?></div></div><?php endif; ?></div>
    <div class="panel"><h2>Fasilitas</h2><div class="facility-grid"><?php foreach($villa['facilities'] as $facility): ?><div class="facility-item"><?= e($facility['name']) ?></div><?php endforeach; ?></div></div>
    <?php if($gallery): ?>
      <div class="panel"><h2>Galeri Villa</h2>
        <?php if(array_filter($gallery,fn($media)=>$isIllustration($media['path']))): ?><p class="muted">Foto ilustrasi merupakan gambar contoh. Foto asli unit ini belum tersedia.</p><?php endif; ?>
        <div class="gallery-grid">
          @foreach(array_slice($gallery,0,3,true) as $index=>$media)
            @include('public._gallery-photo')
          @endforeach
        </div>
        @if(count($gallery)>3)
          <div class="gallery-extra" id="gallery-extra" aria-hidden="true" inert>
            <div class="gallery-extra-inner">
              <div class="gallery-grid">
                @foreach(array_slice($gallery,3,null,true) as $index=>$media)
                  @include('public._gallery-photo')
                @endforeach
              </div>
            </div>
          </div>
          <button type="button" class="btn btn-outline gallery-more-toggle" data-gallery-toggle aria-expanded="false" aria-controls="gallery-extra" data-more-label="Lihat {{ count($gallery)-3 }} foto lainnya">
            <span data-gallery-toggle-label>Lihat {{ count($gallery)-3 }} foto lainnya</span>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </button>
        @endif
      </div>
      <dialog class="gallery-dialog" id="villa-gallery" aria-labelledby="gallery-title">
        <div class="gallery-dialog-header">
          <div><h2 id="gallery-title">Galeri Villa</h2><span data-gallery-count class="muted" aria-live="polite"></span></div>
          <button class="icon-btn" type="button" data-gallery-close aria-label="Tutup galeri"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
        </div>
        <div class="gallery-previews" aria-label="Pratinjau foto">
          <?php foreach($gallery as $index=>$media): ?>
            <button type="button" class="gallery-preview" data-gallery-preview="<?= $index ?>" aria-label="Tampilkan foto <?= $index+1 ?>" aria-pressed="false"><img data-n2k-image loading="lazy" decoding="async" data-src="<?= upload_url($media['path']) ?>" alt="<?= e($media['alt_text'] ?: 'Galeri '.$villa['name']) ?>"></button>
          <?php endforeach; ?>
        </div>
        <div class="gallery-stage">
          <img data-n2k-image data-gallery-image alt="">
          <button type="button" class="gallery-arrow gallery-prev" data-gallery-prev aria-label="Foto sebelumnya"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>
          <button type="button" class="gallery-arrow gallery-next" data-gallery-next aria-label="Foto berikutnya"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
        </div>
        <p class="gallery-caption" data-gallery-caption></p>
      </dialog>
    <?php endif; ?>
    <div class="panel">
      <div class="detail-map-heading">
        <h2>Lokasi dan Destinasi Terdekat</h2>
        <div class="detail-map-actions">
          <button type="button" class="btn btn-outline btn-sm map-locate-btn" id="detail-map-reset">
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5"/><path d="M12 8v4l3 2"/></svg><span>Kembali ke Titik Awal</span>
          </button>
          <button type="button" class="btn btn-outline btn-sm map-locate-btn" id="detail-locate">
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/><path d="M12 2v4m0 12v4M2 12h4m12 0h4"/></svg><span>Titik Saya</span>
          </button>
          <?php if(!empty($villa['address'])): ?>
            <a class="btn btn-primary btn-sm map-locate-btn" target="_blank" rel="noopener" data-track-external data-event="maps_click" data-villa-id="<?= $villa['id'] ?>" href="https://www.google.com/maps/dir/?api=1&destination=<?= rawurlencode(!empty($villa['location_verified']) ? $villa['latitude'].','.$villa['longitude'] : $villa['name'].', '.$villa['address']) ?>">
              <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 11 18-8-8 18-2-8z"/></svg><span>Cek di GMaps</span>
            </a>
          <?php endif; ?>
        </div>
      </div>
      <div id="detail-map" class="map-loading" style="height:360px"></div>
      <p id="detail-location-status" class="muted map-location-status" role="status" aria-live="polite" hidden></p>
      <div class="map-legend compact"><span><i class="legend-dot villa"></i> Villa</span><span><i class="legend-dot tourism"></i> Destinasi wisata</span><span><i class="legend-dot landmark"></i> Lokasi penting lain</span></div>
      <?php if(empty($villa['location_verified'])): ?><p class="muted">Titik lokasi masih berupa perkiraan. Konfirmasi alamat dan pin bangunan kepada admin.</p><?php endif; ?>
      <p class="muted" style="margin-top:12px">Jarak merupakan perkiraan garis lurus berdasarkan koordinat.</p>
      <div class="distance-list" style="margin-top:14px"><?php foreach($villa['destinations'] as $destination): ?><div class="distance-row"><span><?= e($destination['name']) ?></span><strong><?= number_format((float)$destination['distance_km'],1) ?> km</strong></div><?php endforeach; ?></div>
      <?php if($villa['video_route_url']): ?><div class="action-group" style="margin-top:14px"><a class="btn btn-outline" target="_blank" rel="noopener" data-track-external data-event="video_route_click" data-villa-id="<?= $villa['id'] ?>" href="<?= e($villa['video_route_url']) ?>">Video Menuju Unit</a></div><?php endif; ?>
    </div>
    <?php if($villa['reviews']): ?><div class="panel"><h2>Ulasan Customer</h2><div class="review-grid" style="grid-template-columns:repeat(2,1fr)"><?php foreach($villa['reviews'] as $review): ?><article class="review-card"><?php if($review['photo']): ?><img data-n2k-image loading="lazy" decoding="async" src="<?= upload_url($review['photo'],'reviews/placeholder.svg') ?>" alt="Foto ulasan" style="width:100%;height:150px;object-fit:cover;border-radius:12px;margin-bottom:12px"><?php endif; ?><div class="stars"><?= str_repeat('★',(int)$review['rating']) ?></div><blockquote>“<?= e($review['review_text']) ?>”</blockquote><footer><?= $review['is_anonymous']?'Anonim':e($review['reviewer_name']) ?> · <?= date_id($review['created_at']) ?></footer></article><?php endforeach; ?></div></div><?php endif; ?>
    @if($similar)
      <div>
        <div class="section-head"><div><h2>Unit serupa</h2></div></div>
        <div class="villa-grid villa-responsive-list">
          @foreach($similar as $villaCard)
            @include('public._villa-card', ['villa' => $villaCard])
          @endforeach
        </div>
      </div>
    @endif
  </div>
  <aside class="detail-side">
    <div class="panel">
      <span class="eyebrow">Periksa tanggal</span><h3 style="font-size:1.5rem;margin-bottom:5px">Harga & Ketersediaan</h3><p class="muted">Harga tanggal mewakili satu malam, check-in 14.00 hingga check-out 12.00 hari berikutnya.</p>
      <div class="form-grid"><div class="form-group"><label>Check-in</label><input id="villa-checkin" class="form-control" placeholder="Pilih tanggal" disabled></div><div class="form-group"><label>Check-out</label><input id="villa-checkout" class="form-control" placeholder="Pilih tanggal" disabled></div></div>
      <div class="form-group"><label>Alokasi tamu</label><input id="villa-guests" class="form-control" type="number" min="1" <?= $villa['capacity']>0?'max="'.(int)$villa['capacity'].'"':'' ?> value="1"></div>
      <div data-calendar-legend></div><div class="quote-result" id="quote-result"><?php if($isAvailable): ?><div class="status-note" role="status"><span class="skeleton-line"></span><span class="skeleton-line short"></span><span class="sr-only">Memuat kalender unit</span></div><?php else: ?><div class="status-note">Unit sementara tidak tersedia.</div><?php endif; ?></div>
      <div class="action-group" style="margin-top:15px"><button id="add-plan" class="btn btn-primary w-full" type="button" <?= $isAvailable?'':'disabled' ?>>Tambah ke Rencana Menginap</button><button class="btn btn-outline" type="button" data-favorite-id="<?= $villa['id'] ?>">♡</button><button class="btn btn-outline" type="button" data-compare-id="<?= $villa['id'] ?>">⇄</button></div>
      <button id="unit-whatsapp" class="btn btn-success w-full" style="margin-top:9px" type="button" <?= $isAvailable?'':'disabled' ?>><?= $isAvailable?'Tanyakan di WhatsApp':'Unit Sementara Tidak Tersedia' ?></button>
      <div class="status-note" style="margin-top:12px">Ketersediaan terakhir diperbarui <?= date_id($villa['updated_at'],true) ?>. Konfirmasi akhir tetap dilakukan melalui admin N2K.</div>
    </div>
    <?php if($isAvailable&&($villa['otas']||$villa['video_unit_url'])): ?><div class="panel" style="margin-top:16px"><h3>Cek Informasi Lain</h3><div class="external-list"><?php foreach($villa['otas'] as $ota): ?><a class="external-link" target="_blank" rel="noopener" data-track-external data-event="ota_click" data-villa-id="<?= $villa['id'] ?>" data-platform="<?= e($ota['platform_name']) ?>" href="<?= e($ota['url']) ?>"><span>Cek harga terbaru di <?= e($ota['platform_name']) ?></span><strong>↗</strong></a><?php endforeach; ?><?php if($villa['video_unit_url']): ?><a class="external-link" target="_blank" rel="noopener" data-track-external data-event="video_unit_click" data-villa-id="<?= $villa['id'] ?>" href="<?= e($villa['video_unit_url']) ?>"><span>Lihat Video Unit</span><strong>↗</strong></a><?php endif; ?></div></div><?php endif; ?>
  </aside>
</div></section>
<script src="<?= versioned_asset('js/gallery.js') ?>"></script>
<script type="application/ld+json"><?= json_encode([
 '@context'=>'https://schema.org','@type'=>'LodgingBusiness','name'=>$villa['name'],'url'=>url('/villa/'.$villa['slug']),
 'address'=>['@type'=>'PostalAddress','streetAddress'=>$villa['address'],'addressLocality'=>$villa['city'],'addressRegion'=>$villa['province'],'addressCountry'=>'ID'],
 'geo'=>['@type'=>'GeoCoordinates','latitude'=>$villa['latitude'],'longitude'=>$villa['longitude']]
],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?></script>
<script>
document.addEventListener('DOMContentLoaded',async()=>{
 const base=window.N2K.baseUrl,villaId=<?= (int)$villa['id'] ?>,isAvailable=<?= $isAvailable?'true':'false' ?>,admins=<?= json_encode($villa['admins'],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,name=<?= json_encode($villa['name'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,lat=<?= json_encode($villa['latitude']===null?null:(float)$villa['latitude']) ?>,lng=<?= json_encode($villa['longitude']===null?null:(float)$villa['longitude']) ?>,nearbyDestinations=<?= json_encode($villa['destinations'],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
 const dateIso=date=>`${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
 const fmtDate=value=>new Intl.DateTimeFormat('id-ID',{day:'numeric',month:'long',year:'numeric'}).format(new Date(value+'T00:00:00'));
 if(window.L&&Number.isFinite(lat)&&Number.isFinite(lng)){
   const map=L.map('detail-map').setView([lat,lng],15);
   window.N2KLoading.mapTiles(map,L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap contributors'}));
   const bounds=[[lat,lng]];
   const villaMarker=L.marker([lat,lng],{icon:window.N2KMapPin(isAvailable?'#f21f2d':'#b36b00','villa'),title:name,alt:name}).addTo(map).bindPopup(`<strong>${window.N2KEscape(name)}</strong><br>Villa N2K`,{autoPan:false}).openPopup();
   nearbyDestinations.forEach(d=>{
     const dLat=Number(d.latitude),dLng=Number(d.longitude);if(!Number.isFinite(dLat)||!Number.isFinite(dLng))return;
     bounds.push([dLat,dLng]);
     const tourism=String(d.category||'').toLowerCase().includes('wisata');
     const color=tourism?'#1769d2':'#ff7a1a';
     const popup=`<strong>${window.N2KEscape(d.name)}</strong><br><small>${Number(d.distance_km).toLocaleString('id-ID',{maximumFractionDigits:1})} km dari villa</small>`;
     L.marker([dLat,dLng],{icon:window.N2KMapPin(color,tourism?'tourism':'landmark'),title:d.name,alt:d.name}).addTo(map).bindPopup(popup);
   });
   if(bounds.length>1)map.fitBounds(bounds,{padding:[30,30],maxZoom:15,animate:false});
   const initialView={center:map.getCenter(),zoom:map.getZoom()};
   const locateButton=document.querySelector('#detail-locate');
   const resetButton=document.querySelector('#detail-map-reset');
   const locationStatus=document.querySelector('#detail-location-status');
   let userMarker=null,userAccuracy=null,locationRequest=0;
   const showLocationStatus=message=>{locationStatus.textContent=message;locationStatus.hidden=false;};
   resetButton.addEventListener('click',()=>{
     locationRequest++;
     locateButton.disabled=false;
     map.stop();
     map.closePopup();
     map.setView(initialView.center,initialView.zoom,{animate:false});
     villaMarker.openPopup();
     locationStatus.hidden=true;
   });
   locateButton.addEventListener('click',()=>{
     if(!navigator.geolocation){showLocationStatus('Lokasi perangkat tidak tersedia pada browser ini.');return;}
     const request=++locationRequest;
     locateButton.disabled=true;
     showLocationStatus('Mencari lokasi Anda...');
     navigator.geolocation.getCurrentPosition(position=>{
       if(request!==locationRequest)return;
       const {latitude,longitude,accuracy}=position.coords;
       const point=[latitude,longitude];
       if(userMarker)userMarker.setLatLng(point);
       else userMarker=L.circleMarker(point,{radius:9,color:'#fff',weight:3,fillColor:'#2563eb',fillOpacity:1}).addTo(map).bindPopup('Lokasi Anda');
       if(userAccuracy)userAccuracy.setLatLng(point).setRadius(accuracy);
       else userAccuracy=L.circle(point,{radius:accuracy,color:'#2563eb',fillOpacity:.10,weight:1,interactive:false}).addTo(map);
       map.setView(point,Math.max(map.getZoom(),15));
       userMarker.openPopup();
       locateButton.disabled=false;
       showLocationStatus('Peta berpusat pada lokasi Anda.');
     },error=>{
       if(request!==locationRequest)return;
       locateButton.disabled=false;
       const messages={1:'Izin lokasi ditolak. Aktifkan izin lokasi pada browser.',2:'Lokasi Anda belum dapat ditemukan.',3:'Pencarian lokasi terlalu lama. Coba lagi.'};
       showLocationStatus(messages[error.code]||'Lokasi tidak dapat ditemukan.');
     },{enableHighAccuracy:true,timeout:12000,maximumAge:30000});
   });
 } else {
   document.querySelector('#detail-locate').disabled=true;
   document.querySelector('#detail-map-reset').disabled=true;
   document.querySelector('#detail-map').classList.remove('map-loading');
   document.querySelector('#detail-map').innerHTML='<div class="empty-state">Peta lokasi belum tersedia.</div>';
 }
 if(!isAvailable)return;
 const from=dateIso(new Date()),to=dateIso(new Date(Date.now()+366*86400000));let days={};
 const box=document.querySelector('#quote-result');window.N2KLoading.busy(box,'Memuat kalender unit');
 try{const response=await window.N2KLoading.fetch(`${base}/api/villas/${villaId}/calendar?from=${from}&to=${to}`);if(!response.ok)throw new Error();days=(await response.json()).data||{};box.innerHTML='<div class="status-note">Pilih tanggal untuk melihat estimasi harga.</div>';}catch{box.innerHTML='<div class="status-note status-unavailable">Kalender gagal dimuat. Tanggal tetap diperiksa saat meminta harga.</div>';}finally{window.N2KLoading.ready(box);}
 const invalid=Object.values(days).filter(d=>!d.can_check_in).map(d=>d.date);let checkIn='',checkOut='',quote=null;
 const ciInput=document.querySelector('#villa-checkin'),coInput=document.querySelector('#villa-checkout');
 ciInput.disabled=coInput.disabled=false;
 let ci=null,co=null,quoteRequest=0;
 function configureCheckout(){
   quoteRequest++;checkOut='';quote=null;window.N2KLoading.ready(box);box.innerHTML='<div class="status-note">Pilih tanggal untuk melihat estimasi harga.</div>';
   if(!checkIn)return;
   const start=new Date(checkIn+'T00:00:00');let max=new Date(start.getTime()+366*86400000);
   for(let i=1;i<366;i++){const d=dateIso(new Date(start.getTime()+i*86400000));if(days[d]&&!days[d].can_check_in){max=new Date(d+'T00:00:00');break;}}
   const minCheckout=new Date(start.getTime()+86400000);
   if(co){co.clear();co.set('minDate',minCheckout);co.set('maxDate',max);}else{coInput.value='';coInput.min=dateIso(minCheckout);coInput.max=dateIso(max);}
 }
 async function getQuote(){
   if(!checkIn||!checkOut)return;
   const request=++quoteRequest;quote=null;window.N2KLoading.busy(box,'Memeriksa harga dan jadwal',3);
   try{
     const response=await window.N2KLoading.fetch(`${base}/api/villas/${villaId}/quote?check_in=${encodeURIComponent(checkIn)}&check_out=${encodeURIComponent(checkOut)}`),j=await response.json();if(request!==quoteRequest)return;quote=j.data||null;
     if(!quote?.valid){box.innerHTML=`<div class="status-note status-unavailable">${window.N2KEscape(quote?.message||j.message||'Tanggal tidak tersedia.')}</div>`;return;}
     box.innerHTML=quote.nights.map(n=>`<div class="night-row"><span>${fmtDate(n.date)}</span><strong>Rp${Number(n.price).toLocaleString('id-ID')}</strong></div>`).join('')+`<div class="quote-total"><span>${quote.duration} malam</span><strong>Rp${Number(quote.total).toLocaleString('id-ID')}</strong></div>`;
   }catch{if(request!==quoteRequest)return;quote=null;box.innerHTML='<div class="status-note status-unavailable">Harga dan jadwal gagal diperiksa. Coba kembali.</div>';}finally{if(request===quoteRequest)window.N2KLoading.ready(box);}
 }
 if(window.flatpickr){
   document.querySelector('[data-calendar-legend]').innerHTML=window.N2KCalendar.legend();
   ci=flatpickr(ciInput,{disableMobile:true,onDayCreate:window.N2KCalendar.dayClass(days),locale:'id',dateFormat:'Y-m-d',altInput:true,altFormat:'j F Y',minDate:'today',disable:invalid,onChange:dates=>{checkIn=dates[0]?dateIso(dates[0]):'';configureCheckout();}});
   co=flatpickr(coInput,{disableMobile:true,onDayCreate:window.N2KCalendar.dayClass(days,true),locale:'id',dateFormat:'Y-m-d',altInput:true,altFormat:'j F Y',onChange:dates=>{checkOut=dates[0]?dateIso(dates[0]):'';getQuote();}});
 }else{
   ciInput.type='date';coInput.type='date';ciInput.min=from;
   ciInput.addEventListener('change',()=>{checkIn=ciInput.value;configureCheckout();});
   coInput.addEventListener('change',()=>{checkOut=coInput.value;getQuote();});
 }
 document.querySelector('#add-plan').onclick=()=>{if(!quote?.valid){N2KDialog.show('Pilih rentang tanggal yang tersedia terlebih dahulu.',{kind:'warning'});return;}const plan=window.N2KStore.plan();const row={villa_id:villaId,check_in:checkIn,check_out:checkOut,guests:Number(document.querySelector('#villa-guests').value||1),notes:'',quote};const idx=plan.findIndex(x=>Number(x.villa_id)===villaId);if(idx>=0)plan[idx]=row;else plan.push(row);window.N2KStore.setPlan(plan);window.N2KTrack(idx>=0?'plan_update':'plan_add',villaId);N2KDialog.show('Unit ditambahkan ke Rencana Menginap.',{kind:'success'});};
 document.querySelector('#unit-whatsapp').onclick=()=>{const guests=Number(document.querySelector('#villa-guests').value||1);let msg=`Halo Admin N2K, saya ingin menanyakan ${name}.`;if(checkIn&&checkOut)msg+=`\nTanggal: ${fmtDate(checkIn)} sampai ${fmtDate(checkOut)}\nJumlah tamu: ${guests} orang`;if(quote?.valid)msg+=`\nEstimasi website: Rp${Number(quote.total).toLocaleString('id-ID')}`;msg+='\nMohon konfirmasi ketersediaan dan harga terbarunya.';window.openAdminPicker(admins,msg,{source:'villa_detail',villaId});};
});
</script>

@endsection
