<?php
use App\Core\Auth;
$user=Auth::user();
$flashSuccess=flash('success');$flashError=flash('error');
$pageTitle=$pageTitle??'Dashboard N2K';
$isPartner=$user['role']==='partner';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('n2k_theme')||'light'}catch{document.documentElement.dataset.theme='light'}</script>
<link rel="icon" href="<?= asset('n2k-logo.jpg') ?>">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="dashboard-body">
<button class="sidebar-overlay" type="button" data-sidebar-close aria-label="Tutup menu dashboard"></button>
<aside class="sidebar" id="dashboard-sidebar" data-sidebar>
  <button class="icon-btn sidebar-close" type="button" data-sidebar-close aria-label="Tutup menu dashboard"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
  <a class="brand sidebar-brand" href="<?= url('/dashboard') ?>"><img src="<?= asset('n2k-logo.jpg') ?>" alt="N2K"><span><strong>N2K</strong><small><?= $isPartner?'Dashboard Mitra':'Control Center' ?></small></span></a>
  <nav class="sidebar-nav">
  <?php if ($isPartner): ?>
    <a class="<?= request()->is('mitra') ? 'active' : '' ?>" href="<?= url('/mitra') ?>" <?= request()->is('mitra') ? 'aria-current="page"' : '' ?>>Ringkasan</a>
    <a class="<?= request()->is('mitra/pengajuan*') || request()->is('mitra/unit/*') ? 'active' : '' ?>" href="<?= url('/mitra/pengajuan') ?>" <?= request()->is('mitra/pengajuan*') || request()->is('mitra/unit/*') ? 'aria-current="page"' : '' ?>>Pengajuan Unit</a>
    <a class="<?= request()->is('mitra/statistik*') ? 'active' : '' ?>" href="<?= url('/mitra/statistik') ?>" <?= request()->is('mitra/statistik*') ? 'aria-current="page"' : '' ?>>Performa Unit</a>
  <?php else: ?>
    <a class="<?= request()->is('admin') ? 'active' : '' ?>" href="<?= url('/admin') ?>" <?= request()->is('admin') ? 'aria-current="page"' : '' ?>>Ringkasan</a>
    <a class="<?= request()->is('admin/villa*') ? 'active' : '' ?>" href="<?= url('/admin/villa') ?>" <?= request()->is('admin/villa*') ? 'aria-current="page"' : '' ?>>Kelola Unit</a>
    <a class="<?= request()->is('admin/reservasi*') ? 'active' : '' ?>" href="<?= url('/admin/reservasi') ?>" <?= request()->is('admin/reservasi*') ? 'aria-current="page"' : '' ?>>Reservasi & Kalender</a>
    <a class="<?= request()->is('admin/master*') ? 'active' : '' ?>" href="<?= url('/admin/master') ?>" <?= request()->is('admin/master*') ? 'aria-current="page"' : '' ?>>Master Data & Konten</a>
    <a class="<?= request()->is('admin/destinasi*') ? 'active' : '' ?>" href="<?= url('/admin/destinasi') ?>" <?= request()->is('admin/destinasi*') ? 'aria-current="page"' : '' ?>>Master Destinasi</a>
    <a class="<?= request()->is('admin/pengajuan*') ? 'active' : '' ?>" href="<?= url('/admin/pengajuan') ?>" <?= request()->is('admin/pengajuan*') ? 'aria-current="page"' : '' ?>>Pengajuan Mitra</a>
    <a class="<?= request()->is('admin/ulasan*') ? 'active' : '' ?>" href="<?= url('/admin/ulasan') ?>" <?= request()->is('admin/ulasan*') ? 'aria-current="page"' : '' ?>>Ulasan</a>
    <a class="<?= request()->is('admin/analitik*') ? 'active' : '' ?>" href="<?= url('/admin/analitik') ?>" <?= request()->is('admin/analitik*') ? 'aria-current="page"' : '' ?>>Analitik</a>
    <?php if ($user['role']==='owner'): ?>
      <a class="<?= request()->is('admin/pengguna*') ? 'active' : '' ?>" href="<?= url('/admin/pengguna') ?>" <?= request()->is('admin/pengguna*') ? 'aria-current="page"' : '' ?>>Admin & Mitra</a>
      <a class="<?= request()->is('admin/audit*') ? 'active' : '' ?>" href="<?= url('/admin/audit') ?>" <?= request()->is('admin/audit*') ? 'aria-current="page"' : '' ?>>Audit Log</a>
    <?php endif; ?>
  <?php endif; ?>
  </nav>
  <div class="sidebar-bottom"><a href="<?= url('/') ?>" target="_blank">Lihat Website</a><small style="display:block;color:#72819a;padding:4px 12px">v<?= e(config('n2k.version')) ?></small></div>
</aside>
<div class="dashboard-shell">
<header class="dashboard-topbar">
  <button class="icon-btn" type="button" data-sidebar-toggle aria-label="Buka sidebar" aria-controls="dashboard-sidebar" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
  <div class="topbar-title"><strong><?= e($pageTitle) ?></strong><small><?= e(human_status($user['role'])) ?> · <?= e($user['name']) ?></small></div>
  <div class="header-actions">
    <button class="icon-btn theme-toggle" data-theme-toggle aria-label="Ganti tema"><span data-theme-icon aria-hidden="true"></span></button>
    <form method="post" action="<?= url('/logout') ?>"><?= csrf_field() ?><button class="btn btn-outline btn-sm">Keluar</button></form>
  </div>
</header>
<main class="dashboard-content">
<?php if($flashSuccess):?><div class="alert success"><?= e($flashSuccess) ?></div><?php endif; ?>
<?php if($flashError):?><div class="alert danger"><?= e($flashError) ?></div><?php endif; ?>
@yield('content')
</main>
</div>
<script>window.N2K={baseUrl:<?= json_encode(rtrim(config('app.url'),'/')) ?>,csrf:<?= json_encode(csrf_token()) ?>};</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
<script src="<?= asset('js/app.js') ?>"></script><script src="<?= asset('js/dashboard.js') ?>"></script>
</body></html>
