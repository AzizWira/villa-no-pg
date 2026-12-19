@extends('layouts.public')
@section('content')
<section class="login-page"><div class="login-card"><span class="eyebrow">403</span><h1>Akses tidak diizinkan</h1><p>Akun Anda tidak memiliki hak untuk membuka halaman ini.</p><a class="btn btn-primary" href="<?= url('/dashboard') ?>">Kembali ke Dashboard</a></div></section>

@endsection
