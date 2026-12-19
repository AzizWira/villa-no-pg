@extends('layouts.public')
@section('content')
<section class="login-page"><div class="login-card"><span class="eyebrow">Kesalahan sistem</span><h1>Sistem belum dapat memproses permintaan</h1><p><?= e($message??'Terjadi kesalahan pada server.') ?></p><a class="btn btn-primary" href="<?= url('/') ?>">Kembali ke Beranda</a></div></section>

@endsection
