<?php
use App\Core\Auth;
$user=Auth::user();
$flashSuccess=flash('success');$flashError=flash('error');
$pageTitle=$pageTitle??'Dashboard N2K';
$isPartner=$user['role']==='partner';
$usesMap=request()->is('admin/villa/tambah','admin/villa/*/edit','mitra/pengajuan/tambah','mitra/unit/*/ajukan-perubahan');
$usesDatePicker=request()->is('admin/reservasi*','admin/villa/*/harga');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('n2k_theme')||'light'}catch{document.documentElement.dataset.theme='light'}</script>
<link rel="icon" href="<?= asset('n2k-logo.jpg') ?>">
<script src="<?= versioned_asset('js/loading.js') ?>"></script>
@if($usesMap)<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endif
@if($usesDatePicker)<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">@endif
<link rel="stylesheet" href="<?= versioned_asset('css/app.css') ?>">
</head>
<body class="dashboard-body">
<button class="sidebar-overlay" type="button" data-sidebar-close aria-label="Tutup menu dashboard"></button>
<aside class="sidebar" id="dashboard-sidebar" data-sidebar>
  <button class="icon-btn sidebar-close" type="button" data-sidebar-close aria-label="Tutup menu dashboard"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
  <a class="brand sidebar-brand" href="<?= url('/dashboard') ?>"><img data-n2k-image src="<?= asset('n2k-logo.jpg') ?>" alt="N2K"><span><strong>N2K</strong><small><?= $isPartner?'Dashboard Mitra':'Control Center' ?></small></span></a>
  <nav class="sidebar-nav">
  <?php if ($isPartner): ?>
    <a class="<?= request()->is('mitra') ? 'active' : '' ?>" href="<?= url('/mitra') ?>" <?= request()->is('mitra') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'dashboard'])<span>Ringkasan</span></a>
    <a class="<?= request()->is('mitra/pengajuan*') || request()->is('mitra/unit/*') ? 'active' : '' ?>" href="<?= url('/mitra/pengajuan') ?>" <?= request()->is('mitra/pengajuan*') || request()->is('mitra/unit/*') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'clipboard'])<span>Pengajuan Unit</span></a>
    <a class="<?= request()->is('mitra/statistik*') ? 'active' : '' ?>" href="<?= url('/mitra/statistik') ?>" <?= request()->is('mitra/statistik*') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'chart'])<span>Performa Unit</span></a>
  <?php else: ?>
    <a class="<?= request()->is('admin') ? 'active' : '' ?>" href="<?= url('/admin') ?>" <?= request()->is('admin') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'dashboard'])<span>Ringkasan</span></a>
    <a class="<?= request()->is('admin/villa*') ? 'active' : '' ?>" href="<?= url('/admin/villa') ?>" <?= request()->is('admin/villa*') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'building'])<span>Kelola Unit</span></a>
    <a class="<?= request()->is('admin/reservasi*') ? 'active' : '' ?>" href="<?= url('/admin/reservasi') ?>" <?= request()->is('admin/reservasi*') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'calendar'])<span>Reservasi & Kalender</span></a>
    <a class="<?= request()->is('admin/master*') ? 'active' : '' ?>" href="<?= url('/admin/master') ?>" <?= request()->is('admin/master*') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'settings'])<span>Master Data & Konten</span></a>
    <a class="<?= request()->is('admin/destinasi*') ? 'active' : '' ?>" href="<?= url('/admin/destinasi') ?>" <?= request()->is('admin/destinasi*') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'pin'])<span>Master Destinasi</span></a>
    <a class="<?= request()->is('admin/pengajuan*') ? 'active' : '' ?>" href="<?= url('/admin/pengajuan') ?>" <?= request()->is('admin/pengajuan*') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'clipboard'])<span>Pengajuan Mitra</span></a>
    <a class="<?= request()->is('admin/ulasan*') ? 'active' : '' ?>" href="<?= url('/admin/ulasan') ?>" <?= request()->is('admin/ulasan*') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'message'])<span>Ulasan</span></a>
    <a class="<?= request()->is('admin/analitik*') ? 'active' : '' ?>" href="<?= url('/admin/analitik') ?>" <?= request()->is('admin/analitik*') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'chart'])<span>Analitik</span></a>
    <?php if ($user['role']==='owner'): ?>
      <a class="<?= request()->is('admin/pengguna*') ? 'active' : '' ?>" href="<?= url('/admin/pengguna') ?>" <?= request()->is('admin/pengguna*') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'users'])<span>Admin & Mitra</span></a>
      <a class="<?= request()->is('admin/audit*') ? 'active' : '' ?>" href="<?= url('/admin/audit') ?>" <?= request()->is('admin/audit*') ? 'aria-current="page"' : '' ?>>@include('components.nav-icon',['icon'=>'shield'])<span>Audit Log</span></a>
    <?php endif; ?>
  <?php endif; ?>
  </nav>
  <div class="sidebar-bottom"><a href="<?= url('/') ?>" target="_blank" rel="noopener" class="sidebar-website-btn">@include('components.nav-icon',['icon'=>'external'])<span>Lihat Website</span></a><small class="sidebar-version">v<?= e(config('n2k.version')) ?></small></div>
</aside>
<div class="dashboard-shell">
<header class="dashboard-topbar">
  <button class="icon-btn" type="button" data-sidebar-toggle aria-label="Buka sidebar" aria-controls="dashboard-sidebar" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
  <div class="topbar-title"><strong><?= e($pageTitle) ?></strong><small><?= e(human_status($user['role'])) ?> · <?= e($user['name']) ?></small></div>
  <div class="header-actions">
    <button class="icon-btn theme-toggle" data-theme-toggle aria-label="Ganti tema"><span data-theme-icon aria-hidden="true"></span></button>
    <form method="post" action="<?= url('/logout') ?>" data-logout-form data-no-loading="true"><?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm" aria-haspopup="dialog">Keluar</button></form>
  </div>
</header>
<main class="dashboard-content" data-page-content>
<?php if($flashSuccess):?><div class="alert success"><?= e($flashSuccess) ?></div><?php endif; ?>
<?php if($flashError):?><div class="alert danger"><?= e($flashError) ?></div><?php endif; ?>
@if(request()->is('admin','admin/analitik','admin/reservasi','admin/ulasan','admin/pengajuan','admin/audit','mitra','mitra/statistik','mitra/pengajuan') && db()->scalar("SELECT COUNT(*) FROM site_content WHERE content_key='demo_scenario_v1'"))
  <div class="status-note demo-data-note">Data simulasi demo tersedia. Angka analitik, reservasi, dan ulasan contoh dapat digunakan untuk demonstrasi alur sistem.</div>
@endif
@yield('content')
</main>
</div>
<dialog class="logout-dialog" data-logout-dialog aria-labelledby="logout-title">
  <div class="logout-symbol">@include('components.nav-icon',['icon'=>'logout'])</div>
  <h2 id="logout-title">Keluar dari dashboard?</h2>
  <p>Anda perlu masuk kembali untuk mengakses dashboard.</p>
  <div class="logout-actions">
    <button type="button" class="btn btn-outline" data-logout-cancel autofocus>Batal</button>
    <button type="button" class="btn btn-danger" data-logout-confirm>Keluar</button>
  </div>
</dialog>
<script>window.N2K={baseUrl:<?= json_encode(rtrim(config('app.url'),'/')) ?>,csrf:<?= json_encode(csrf_token()) ?>};</script>
@if($usesMap)<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>@endif
@if($usesDatePicker)<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>@endif
<script src="<?= versioned_asset('js/dialog.js') ?>"></script><script src="<?= versioned_asset('js/select.js') ?>"></script><script src="<?= versioned_asset('js/app.js') ?>"></script><script src="<?= versioned_asset('js/dashboard.js') ?>"></script>
<script src="<?= versioned_asset('js/validation.js') ?>"></script>
</body></html>
