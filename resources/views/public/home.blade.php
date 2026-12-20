@extends('layouts.public')
@section('content')
<?php $pageTitle='N2K Villa & Interior — Portal Villa Kota Batu'; ?>
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="eyebrow">Portal Resmi Villa N2K</span>
      <h1><?= e($siteContent['hero_title']??'Temukan Villa N2K yang Paling Cocok untuk Liburan Anda') ?></h1>
      <p><?= e($siteContent['hero_subtitle']??'Jelajahi seluruh unit N2K dalam satu tempat, periksa harga dan ketersediaan, bandingkan pilihan, lalu lanjutkan langsung ke admin penanggung jawab.') ?></p>
      <div class="hero-points"><span>Lokasi strategis</span><span>Nyaman untuk keluarga</span><span><?= $stats['villas'] ?> unit terpusat</span><span>Harga terjangkau</span></div>
      <div class="action-group"><a class="btn btn-primary" href="<?= url('/villa') ?>">Jelajahi Semua Villa</a><button class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,.25)" data-open-general-wa>Hubungi Admin</button></div>
    </div>
    <div class="hero-visual">
      <div class="hero-image-wrap" data-hero-carousel="<?= e(json_encode($heroPhotos, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
        <img data-n2k-image fetchpriority="high" decoding="async" src="<?= e($heroPhotos[0]['url']??upload_url(null)) ?>" alt="<?= e($heroPhotos[0]['alt']??'Villa N2K Kota Batu') ?>">
      </div>
      @if(count($heroPhotos)>1)<button class="hero-carousel-control" type="button" data-hero-pause aria-label="Jeda slideshow" aria-pressed="false">Ⅱ</button>@endif
      <div class="hero-stat one"><strong><?= $stats['villas'] ?>+</strong><small>unit aktif terpusat</small></div>
      <div class="hero-stat two"><strong>14.00</strong><small>waktu check-in</small></div>
    </div>
  </div>
</section>

<div class="container search-panel">
  <form class="search-box" action="<?= url('/villa') ?>" method="get">
    <div class="search-field"><label>Check-in</label><input type="date" name="check_in" min="<?= date('Y-m-d') ?>"></div>
    <div class="search-field"><label>Check-out</label><input type="date" name="check_out" min="<?= date('Y-m-d',strtotime('+1 day')) ?>"></div>
    <div class="search-field"><label>Jumlah tamu</label><input type="number" name="guests" min="1" placeholder="Contoh: 15"></div>
    <div class="search-field"><label>Budget per malam</label><input type="number" name="budget" min="0" placeholder="Rp"></div>
    <button class="btn btn-primary" type="submit">Cari Villa</button>
  </form>
</div>

<section class="section-sm"><div class="container stats-row">
  <div class="stat-card"><strong><?= $stats['villas'] ?>+</strong><span>unit dalam satu katalog</span></div>
  <div class="stat-card"><strong><?= $stats['destinations'] ?></strong><span>destinasi populer terpetakan</span></div>
  <div class="stat-card"><strong><?= $stats['reviews'] ?></strong><span>{{ isset($siteContent['demo_scenario_v1']) ? 'ulasan (termasuk contoh demo)' : 'ulasan customer terverifikasi token' }}</span></div>
</div></section>

<section class="section"><div class="container">
  <div class="section-head"><div><span class="eyebrow">Pilihan populer</span><h2>Villa unggulan N2K</h2><p>Mulai dari unit keluarga hingga vila berkapasitas besar untuk rombongan.</p></div><a class="btn btn-outline" href="<?= url('/villa') ?>">Lihat Semua</a></div>
  <div class="villa-grid villa-responsive-list">
    @foreach($featured as $villa)
      @include('public._villa-card', ['villa' => $villa])
    @endforeach
  </div>
</div></section>

<section class="section" style="background:var(--surface-2)"><div class="container">
  <div class="section-head"><div><span class="eyebrow">Temukan lebih cepat</span><h2>Cari berdasarkan kebutuhan</h2></div></div>
  <div class="category-grid">
    <?php foreach($categories as $category): ?><a class="category-card" href="<?= url('/villa?category='.$category['id']) ?>"><strong><?= e($category['name']) ?></strong><span><?= (int)$category['villa_count'] ?> unit tersedia di katalog</span></a><?php endforeach; ?>
  </div>
</div></section>

<section class="section"><div class="container split-section">
  <div><span class="eyebrow">Lebih dari katalog</span><h2 style="font-size:clamp(2rem,5vw,3.2rem);line-height:1.1"><?= e($siteContent['about_title']??'Semua pilihan, lokasi, dan informasi dalam satu portal.') ?></h2><p class="muted"><?= e($siteContent['about_text']??'Tidak perlu lagi mencari unit N2K satu per satu atau menanyakan daftar yang sangat panjang kepada admin.') ?></p><a class="btn btn-primary" href="<?= url('/peta') ?>">Buka Peta Seluruh Unit</a></div>
  <div class="feature-list">
    <div class="feature-item"><span class="feature-icon">01</span><div><h4>Villa Finder</h4><p>Filter berdasarkan tanggal, kapasitas, fasilitas, budget, kategori, dan kebutuhan connection.</p></div></div>
    <div class="feature-item"><span class="feature-icon">02</span><div><h4>Rencana Menginap</h4><p>Pilih beberapa unit, atur tanggal serta alokasi tamu, lalu kirim format terstruktur ke WhatsApp.</p></div></div>
    <div class="feature-item"><span class="feature-icon">03</span><div><h4>Ketersediaan Terpusat</h4><p>Kalender publik mengikuti reservasi, blokir, perawatan, harga, dan status unit.</p></div></div>
  </div>
</div></section>

<?php if($reviews): ?><section class="section"><div class="container"><div class="section-head"><div><span class="eyebrow">Pengalaman tamu</span><h2>Ulasan terbaru</h2></div></div><div class="review-grid">
<?php foreach($reviews as $review): ?><article class="review-card"><div class="stars"><?= str_repeat('★',(int)$review['rating']) ?></div><blockquote>“<?= e($review['review_text']) ?>”</blockquote><footer><?= $review['is_anonymous']?'Anonim':e($review['reviewer_name']) ?> · <a href="<?= url('/villa/'.$review['villa_slug']) ?>"><?= e($review['villa_name']) ?></a></footer></article><?php endforeach; ?>
</div></div></section><?php endif; ?>

<section class="section"><div class="container"><div class="cta-band"><div><h2>Masih bingung memilih unit?</h2><p>Tanyakan kebutuhan Anda kepada asisten N2K atau admin resmi melalui WhatsApp.</p></div><div class="action-group"><button class="btn btn-primary" data-open-chat>Tanya Asisten AI</button><button class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,.25)" data-open-general-wa>WhatsApp Admin</button></div></div></div></section>

@endsection
