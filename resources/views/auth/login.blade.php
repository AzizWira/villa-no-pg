@extends('layouts.public')
@section('content')
<?php $pageTitle='Masuk Dashboard N2K'; ?>
<section class="login-page">
  <form class="login-card" method="post" action="<?= url('/login') ?>">
    <?= csrf_field() ?>
    <div class="brand"><img data-n2k-image src="<?= asset('n2k-logo.jpg') ?>" alt="Logo N2K"><span><strong>N2K</strong><small>Dashboard Portal</small></span></div>
    <h1>Masuk Dashboard</h1>
    <p>Akses khusus owner, admin, dan mitra N2K.</p>
    <?php if($msg=flash('error')):?><div class="alert danger"><?= e($msg) ?></div><?php endif; ?>
    <div class="form-stack">
      <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></div>
      <div class="form-group">
        <label>Kata sandi</label>
        <div class="password-field">
          <input class="form-control" type="password" name="password" autocomplete="current-password" required>
          <button class="password-toggle" type="button" data-password-toggle aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi"><span data-password-icon></span></button>
        </div>
      </div>
      <button class="btn btn-primary" type="submit">Masuk</button>
    </div>
    <p style="font-size:.78rem;margin-top:18px">Gunakan akun yang diberikan owner N2K. Customer tidak memerlukan akun.</p>
  </form>
</section>
@endsection
