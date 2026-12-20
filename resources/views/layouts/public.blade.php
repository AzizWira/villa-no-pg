<?php
$flashSuccess = flash('success');
$flashError = flash('error');
$pageTitle = $pageTitle ?? 'N2K Villa & Interior';
$pageDescription = $pageDescription ?? 'Portal resmi pencarian dan informasi Villa N2K di Kota Batu.';
$isHome = request()->is('/');
$isVilla = request()->is('villa') || request()->is('villa/*');
$isMap = request()->is('peta');
$isFavorite = request()->is('favorit');
$isCompare = request()->is('bandingkan');
$isPlan = request()->is('rencana-menginap');
$usesMap = $isMap || request()->is('villa/*');
$usesDatePicker = $isHome || $isVilla || $isPlan;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="theme-color" content="#0b1220">
  <title><?= e($pageTitle) ?></title>
  <script>try{document.documentElement.dataset.theme=localStorage.getItem('n2k_theme')||'light'}catch{document.documentElement.dataset.theme='light'}</script>
  <link rel="icon" href="<?= asset('n2k-logo.jpg') ?>">
  <script src="<?= versioned_asset('js/loading.js') ?>"></script>
@if($usesMap)<link rel="stylesheet" href="<?= versioned_asset('vendor/leaflet/leaflet.css') ?>">@endif
  @if($usesDatePicker)<link rel="stylesheet" href="<?= versioned_asset('vendor/flatpickr/flatpickr.min.css') ?>">@endif
  <link rel="stylesheet" href="<?= versioned_asset('css/app.css') ?>">
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= url('/') ?>" aria-label="N2K Villa & Interior">
      <img data-n2k-image src="<?= asset('n2k-logo.jpg') ?>" alt="Logo N2K Villa & Interior">
      <span><strong>N2K</strong><small>Villa & Interior</small></span>
    </a>
    <nav class="main-nav" data-main-nav>
      <a class="<?= $isHome ? 'active' : '' ?>" href="<?= url('/') ?>" <?= $isHome ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'home'])<span>Beranda</span></a>
      <a class="<?= $isVilla ? 'active' : '' ?>" href="<?= url('/villa') ?>" <?= $isVilla ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'search'])<span>Cari Villa</span></a>
      <a class="<?= $isMap ? 'active' : '' ?>" href="<?= url('/peta') ?>" <?= $isMap ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'map'])<span>Peta Unit</span></a>
      <a class="<?= $isFavorite ? 'active' : '' ?>" href="<?= url('/favorit') ?>" <?= $isFavorite ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'heart'])<span>Favorit</span> <span class="count-badge" data-favorite-count>0</span></a>
      <a class="<?= $isCompare ? 'active' : '' ?>" href="<?= url('/bandingkan') ?>" data-compare-link <?= $isCompare ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'compare'])<span>Bandingkan</span> <span class="count-badge" data-compare-count>0</span></a>
      <a class="<?= $isPlan ? 'active' : '' ?>" href="<?= url('/rencana-menginap') ?>" <?= $isPlan ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'calendar'])<span>Rencana Menginap</span> <span class="count-badge" data-plan-count>0</span></a>
      <?php if (auth()->check()): ?><a href="<?= url('/dashboard') ?>">@include('components.nav-icon',['icon'=>'dashboard'])<span>Dashboard</span></a><?php endif; ?>
    </nav>
    <div class="header-actions">
      <button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Ganti ke mode gelap" title="Ganti tema">
        <span data-theme-icon aria-hidden="true"></span>
      </button>
      <button class="icon-btn mobile-menu-toggle" type="button" data-mobile-menu aria-label="Buka menu" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
    </div>
  </div>
</header>

<?php if ($flashSuccess || $flashError): ?>
<div class="container flash-wrap">
  <?php if ($flashSuccess): ?><div class="alert success"><?= e($flashSuccess) ?></div><?php endif; ?>
  <?php if ($flashError): ?><div class="alert danger"><?= e($flashError) ?></div><?php endif; ?>
</div>
<?php endif; ?>

<main data-page-content>@yield('content')</main>

<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <div class="brand footer-brand"><img data-n2k-image src="<?= asset('n2k-logo.jpg') ?>" alt="Logo N2K"><span><strong>N2K</strong><small>Villa & Interior</small></span></div>
      <p>Portal resmi untuk menemukan unit, memeriksa harga dan ketersediaan, serta terhubung dengan admin N2K.</p>
    </div>
    <div><h4>Navigasi</h4><a href="<?= url('/villa') ?>">Katalog Villa</a><a href="<?= url('/peta') ?>">Peta Unit</a><a href="<?= url('/favorit') ?>">Villa Favorit</a><a href="<?= url('/rencana-menginap') ?>">Rencana Menginap</a></div>
    <div><h4>Catatan</h4><p>Pembayaran hanya dilakukan melalui chat admin resmi N2K atau aplikasi eksternal yang tersedia pada masing-masing unit.</p></div>
  </div>
  <div class="container footer-bottom">© <?= date('Y') ?> N2K Villa & Interior. Kota Batu.</div>
</footer>

<div class="floating-stack">
  <button type="button" class="floating-btn wa" data-open-general-wa aria-label="Hubungi WhatsApp" title="Hubungi WhatsApp">
    <svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M16.03 4.8a10.9 10.9 0 0 0-9.36 16.5L5.1 27.2l6.04-1.58A10.9 10.9 0 1 0 16.03 4.8Zm0 19.95c-1.7 0-3.35-.46-4.79-1.34l-.34-.2-3.58.94.96-3.49-.22-.36a9.04 9.04 0 1 1 7.97 4.45Zm4.96-6.77c-.27-.14-1.61-.8-1.86-.89-.25-.09-.43-.14-.61.14-.18.27-.7.89-.86 1.07-.16.18-.32.2-.59.07-.27-.14-1.15-.42-2.19-1.35-.81-.72-1.36-1.62-1.52-1.89-.16-.27-.02-.42.12-.55.12-.12.27-.32.41-.48.14-.16.18-.27.27-.46.09-.18.05-.34-.02-.48-.07-.14-.61-1.47-.84-2.01-.22-.53-.45-.46-.61-.47h-.52c-.18 0-.48.07-.73.34-.25.27-.96.94-.96 2.29s.98 2.65 1.12 2.83c.14.18 1.93 2.95 4.68 4.14.65.28 1.16.45 1.56.58.66.21 1.25.18 1.72.11.52-.08 1.61-.66 1.84-1.3.23-.64.23-1.19.16-1.3-.07-.12-.25-.18-.52-.32Z"/></svg>
  </button>
  <button type="button" class="floating-btn ai" data-open-chat aria-label="Buka asisten N2K" title="Asisten N2K">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 13v-2a8 8 0 0 1 16 0v6a4 4 0 0 1-4 4h-2"/><rect x="3" y="11" width="4" height="7" rx="1.5"/><rect x="17" y="11" width="4" height="7" rx="1.5"/><rect x="11" y="19.5" width="4" height="2.5" rx="1.25" fill="currentColor" stroke="none"/></svg>
  </button>
</div>

<div class="modal" data-modal="general-wa" aria-hidden="true">
  <div class="modal-backdrop" data-close-modal></div>
  <div class="modal-panel compact">
    <div class="modal-head"><div><small>Kontak Resmi</small><h3>Pilih Admin N2K</h3></div><button class="icon-btn" type="button" data-close-modal aria-label="Tutup dialog"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
    <div data-general-admin-list class="admin-list"><div class="skeleton-line"></div></div>
  </div>
</div>

<div class="chat-panel" data-chat-panel aria-hidden="true">
  <div class="chat-head">
    <div class="chat-title"><strong>Asisten Villa N2K</strong><small>Jawaban berdasarkan database publik N2K</small></div>
    <div class="chat-head-actions">
      <button class="chat-icon-btn" type="button" data-clear-chat title="Hapus riwayat percakapan" aria-label="Hapus riwayat percakapan">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 10v6M14 10v6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </button>
      <button class="chat-icon-btn" type="button" data-close-chat aria-label="Tutup asisten"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
    </div>
  </div>
  <div class="chat-messages" data-chat-messages></div>
  <div class="chat-history-tools">
    <label><input type="checkbox" data-chat-history-toggle> Simpan riwayat di perangkat ini</label>
    <small data-chat-mode>AI N2K</small>
  </div>
  <form class="chat-form" data-chat-form>
    <?= csrf_field() ?>
    <input name="question" maxlength="500" placeholder="Contoh: villa untuk 15 orang dekat Museum Angkut" autocomplete="off" required>
    <button class="btn btn-primary" type="submit">Kirim</button>
  </form>
</div>

<script>
window.N2K={baseUrl:<?= json_encode(rtrim(config('app.url'),'/')) ?>,csrf:<?= json_encode(csrf_token()) ?>};
</script>
@if($usesMap)<script src="<?= versioned_asset('vendor/leaflet/leaflet.js') ?>"></script>@endif
@if($usesDatePicker)<script src="<?= versioned_asset('vendor/flatpickr/flatpickr.min.js') ?>"></script>
<script src="<?= versioned_asset('vendor/flatpickr/l10n/id.js') ?>"></script>@endif
<script src="<?= versioned_asset('js/dialog.js') ?>"></script><script src="<?= versioned_asset('js/select.js') ?>"></script><script src="<?= versioned_asset('js/app.js') ?>"></script>
<script src="<?= versioned_asset('js/validation.js') ?>"></script>
</body>
</html>
