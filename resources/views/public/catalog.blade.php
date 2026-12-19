@extends('layouts.public')
@section('content')
<?php $pageTitle='Cari Villa N2K'; ?>
<section class="page-head"><div class="container"><span class="eyebrow">Katalog terpusat</span><h1>Temukan Villa N2K</h1><p>Gunakan filter agar pilihan yang tampil sesuai kapasitas, fasilitas, tanggal, dan budget Anda.</p></div></section>
<section class="section-sm"><div class="container catalog-layout">
  <form class="filter-panel" data-filter-panel method="get" action="<?= url('/villa') ?>">
    <div style="display:flex;justify-content:space-between"><h3>Filter Villa</h3><button type="button" class="icon-btn mobile-filter-btn" onclick="this.closest('.filter-panel').classList.remove('open')">×</button></div>
    <div class="form-stack">
      <div class="form-group"><label>Kata kunci</label><input class="form-control" name="q" value="<?= e($filters['q']) ?>" placeholder="Nama unit atau lokasi"></div>
      <div class="form-grid"><div class="form-group"><label>Check-in</label><input class="form-control" type="date" name="check_in" value="<?= e($filters['check_in']) ?>"></div><div class="form-group"><label>Check-out</label><input class="form-control" type="date" name="check_out" value="<?= e($filters['check_out']) ?>"></div></div>
      <div class="form-grid"><div class="form-group"><label>Jumlah tamu</label><input class="form-control" type="number" min="1" name="guests" value="<?= e($filters['guests']) ?>"></div><div class="form-group"><label>Jumlah kamar</label><input class="form-control" type="number" min="1" name="bedrooms" value="<?= e($filters['bedrooms']) ?>"></div></div>
      <div class="form-group"><label>Budget</label><input class="form-control" type="number" min="0" name="budget" value="<?= e($filters['budget']) ?>" placeholder="Nominal rupiah"></div>
      <div class="form-group"><label>Jenis budget</label><select class="form-control" name="budget_mode"><option value="night" <?= selected($filters['budget_mode'],'night') ?>>Per malam</option><option value="total" <?= selected($filters['budget_mode'],'total') ?>>Total periode</option></select></div>
      <div class="form-group"><label>Kategori</label><select class="form-control" name="category"><option value="">Semua kategori</option><?php foreach($categories as $category): ?><option value="<?= $category['id'] ?>" <?= selected($filters['category'],$category['id']) ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Fasilitas utama</label><select class="form-control" name="facility"><option value="">Semua fasilitas</option><?php foreach($facilities as $facility): ?><option value="<?= $facility['id'] ?>" <?= selected($filters['facility'],$facility['id']) ?>><?= e($facility['name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Destinasi tujuan</label><select class="form-control" name="destination"><option value="">Semua destinasi</option><?php foreach($destinations as $destination): ?><option value="<?= $destination['id'] ?>" <?= selected($filters['destination'],$destination['id']) ?>><?= e($destination['name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-grid"><div class="form-group"><label>Area</label><input class="form-control" name="area" value="<?= e($filters['area']) ?>" placeholder="Sisir, Oro-Oro Ombo"></div><div class="form-group"><label>Rating minimal</label><select class="form-control" name="rating"><option value="">Semua rating</option><option value="4" <?= selected($filters['rating'],'4') ?>>4,0 ke atas</option><option value="4.5" <?= selected($filters['rating'],'4.5') ?>>4,5 ke atas</option></select></div></div>
      <label class="check"><input type="checkbox" name="connection" value="1" <?= checked((bool)$filters['connection']) ?>> Membutuhkan connection villa</label>
      <button class="btn btn-primary" type="submit">Terapkan Filter</button><a class="btn btn-outline" href="<?= url('/villa') ?>">Reset</a>
    </div>
  </form>
  <div>
    <div class="catalog-toolbar"><div><button class="btn btn-outline mobile-filter-btn" type="button" onclick="document.querySelector('[data-filter-panel]').classList.add('open')">Buka Filter</button> <strong><?=  $villas->total() ?> unit ditemukan</strong></div><form method="get"><?php foreach($filters as $key=>$value): if($key==='sort'||$value==='')continue; ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?><select class="form-control" name="sort" onchange="this.form.submit()"><option value="relevance" <?= selected($filters['sort'],'relevance') ?>>Paling relevan</option><option value="rating" <?= selected($filters['sort'],'rating') ?>>Rating tertinggi</option><option value="price_asc" <?= selected($filters['sort'],'price_asc') ?>>Harga terendah</option><option value="price_desc" <?= selected($filters['sort'],'price_desc') ?>>Harga tertinggi</option><option value="views" <?= selected($filters['sort'],'views') ?>>Paling sering dilihat</option><option value="whatsapp" <?= selected($filters['sort'],'whatsapp') ?>>Paling sering ditanyakan</option></select></form></div>
    @if($villas->count())
      <div class="villa-grid">
        @foreach($villas as $villa)
          @include('public._villa-card', ['villa' => $villa])
        @endforeach
      </div>
      <nav class="action-group" aria-label="Halaman katalog" style="margin-top:20px">
        @if($villas->previousPageUrl()) <a class="btn btn-outline" href="{{ $villas->previousPageUrl() }}">Sebelumnya</a> @endif
        <span>Halaman {{ $villas->currentPage() }} dari {{ max(1,$villas->lastPage()) }}</span>
        @if($villas->nextPageUrl()) <a class="btn btn-outline" href="{{ $villas->nextPageUrl() }}">Berikutnya</a> @endif
      </nav>
    @else
      <div class="empty-state">
        <h3>Belum ada unit yang cocok</h3>
        <p>Ubah tanggal, kapasitas, budget, atau fasilitas yang dipilih.</p>
        <a class="btn btn-primary" href="{{ url('/villa') }}">Reset Pencarian</a>
      </div>
    @endif
  </div>
</div></section>

@endsection
