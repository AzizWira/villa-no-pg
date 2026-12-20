@extends('layouts.public')
@section('content')
<?php $pageTitle='Villa Favorit N2K'; ?>
<section class="page-head"><div class="container"><span class="eyebrow">Tersimpan di perangkat ini</span><h1>Villa Favorit</h1><p>Simpan unit yang menarik tanpa login. Data favorit hanya tersimpan pada browser dan perangkat yang sedang digunakan.</p></div></section>
<section class="section-sm"><div class="container"><div class="empty-state hidden" data-favorite-empty><h3>Belum ada villa favorit</h3><p>Gunakan tombol hati pada card atau detail villa untuk menyimpan pilihan.</p><a class="btn btn-primary" href="<?= url('/villa') ?>">Cari Villa</a></div><div class="villa-grid villa-responsive-list" data-favorite-list></div></div></section>
<script>
{const list=document.querySelector('[data-favorite-list]');list.innerHTML=window.N2KLoading.cards(2);list.setAttribute('aria-busy','true');}
document.addEventListener('DOMContentLoaded',async()=>{
 const list=document.querySelector('[data-favorite-list]'),empty=document.querySelector('[data-favorite-empty]');
 const ids=window.N2KStore.favorites();
 if(!ids.length){list.innerHTML='';list.removeAttribute('aria-busy');empty.classList.remove('hidden');return;}
 list.innerHTML=window.N2KSkeletonCards(Math.min(ids.length,6));list.setAttribute('aria-busy','true');
 try{
   const response=await window.N2KLoading.fetch(`${window.N2K.baseUrl}/api/villas?ids=${ids.join(',')}`);if(!response.ok)throw new Error('Gagal');const json=await response.json();list.innerHTML='';
   const villas=json.data||[];
   if(!villas.length){empty.classList.remove('hidden');return;}
   villas.forEach(v=>{
     const price=Number(v.starting_price)>0&&Number(v.starting_price)<999999999?`Mulai Rp${Number(v.starting_price).toLocaleString('id-ID')}/malam`:'Harga belum ditentukan';
     const card=document.createElement('article');card.className='villa-card';
     card.innerHTML=`<a class="villa-image" href="${v.detail_url}"><img data-n2k-image loading="lazy" decoding="async" src="${v.image_url}" alt="${window.N2KEscape(v.name)}"></a><div class="villa-body"><div class="villa-title-row"><div><h3><a href="${v.detail_url}">${window.N2KEscape(v.name)}</a></h3><p>${v.capacity?Number(v.capacity)+" tamu":"Kapasitas: konfirmasi admin"} · ${v.bedrooms?Number(v.bedrooms)+" kamar":"Kamar: konfirmasi admin"} · ${v.bathrooms?Number(v.bathrooms)+" kamar mandi":"Kamar mandi: konfirmasi admin"}</p></div><button class="heart-btn active" type="button" data-remove-favorite="${v.id}" aria-label="Hapus dari favorit">♥</button></div><div class="villa-meta"><span>${v.capacity?Number(v.capacity)+" tamu":"Kapasitas: konfirmasi admin"}</span><span>${v.bedrooms?Number(v.bedrooms)+" kamar":"Kamar: konfirmasi admin"}</span><span>★ ${Number(v.rating_avg||0).toFixed(1)}</span></div><div class="villa-footer"><div><small>Mulai dari</small><strong>${price}</strong></div><div class="card-actions"><a class="btn btn-primary btn-sm" href="${v.detail_url}">Lihat Detail</a></div></div></div>`;
     card.querySelector('[data-remove-favorite]').onclick=()=>{window.N2KStore.setFavorites(window.N2KStore.favorites().filter(id=>id!==Number(v.id)));window.N2KTrack('favorite_remove',v.id);card.remove();if(!list.children.length)empty.classList.remove('hidden');};
     list.appendChild(card);
   });
 }catch{list.innerHTML='';empty.classList.remove('hidden');empty.querySelector('h3').textContent='Favorit gagal dimuat';empty.querySelector('p').textContent='Data favorit gagal dimuat. Coba muat ulang halaman.';}finally{list.removeAttribute('aria-busy');}
});
</script>

@endsection
