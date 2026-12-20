@extends('layouts.public')
@section('content')
<?php $pageTitle='Cari Villa N2K'; ?>
<section class="page-head catalog-page-head"><div class="container"><span class="eyebrow">Katalog terpusat</span><h1>Temukan Villa N2K</h1><p>Gunakan filter agar pilihan yang tampil sesuai kapasitas, fasilitas, tanggal, dan budget Anda.</p></div></section>
<section class="section-sm catalog-section"><div class="container catalog-layout">
  <form class="filter-panel" id="catalog-filter" data-filter-panel method="get" action="<?= url('/villa') ?>">
    <div class="filter-panel-heading"><h3>Filter Villa</h3><button type="button" class="icon-btn filter-close" data-filter-close aria-label="Tutup filter" title="Tutup filter"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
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
  <button type="button" class="filter-overlay" data-filter-close aria-label="Tutup filter"></button>
  <div class="catalog-results">
    <div class="catalog-toolbar"><button class="btn btn-outline mobile-filter-btn" type="button" data-filter-open aria-controls="catalog-filter" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16M8 5v4M16 10v4M10 15v4"/></svg>Buka Filter</button><strong class="catalog-count"><?= $villas->total() ?> unit ditemukan</strong><form class="catalog-sort" method="get"><?php foreach($filters as $key=>$value): if($key==='sort'||$value==='')continue; ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?><select class="form-control" name="sort" aria-label="Urutkan villa" onchange="this.form.requestSubmit()"><option value="relevance" <?= selected($filters['sort'],'relevance') ?>>Paling relevan</option><option value="rating" <?= selected($filters['sort'],'rating') ?>>Rating tertinggi</option><option value="price_asc" <?= selected($filters['sort'],'price_asc') ?>>Harga terendah</option><option value="price_desc" <?= selected($filters['sort'],'price_desc') ?>>Harga tertinggi</option><option value="views" <?= selected($filters['sort'],'views') ?>>Paling sering dilihat</option><option value="whatsapp" <?= selected($filters['sort'],'whatsapp') ?>>Paling sering ditanyakan</option></select></form></div>
    @if($villas->count())
      <div class="villa-grid villa-responsive-list">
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
