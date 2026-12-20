@extends('layouts.public')
@section('content')
<?php $pageTitle='Rencana Menginap N2K'; ?>
<section class="page-head"><div class="container"><span class="eyebrow">Bukan checkout</span><h1>Rencana Menginap</h1><p>Susun beberapa unit, tanggal, dan alokasi tamu. Daftar ini hanya membentuk format pertanyaan ke WhatsApp dan tidak memblokir kalender.</p></div></section>
<section class="section-sm" data-plan-root><div class="container plan-layout"><div><div class="empty-state hidden" data-plan-empty><h3>Rencana masih kosong</h3><p>Tambahkan unit dari katalog atau rekomendasi chatbot.</p><a class="btn btn-primary" href="<?= url('/villa') ?>">Cari Villa</a></div><div class="plan-list" data-plan-list></div></div><aside class="panel plan-summary hidden" data-plan-placeholder aria-hidden="true"><div class="skeleton-line"></div><div class="skeleton-line short"></div><div class="skeleton-line"></div></aside><aside class="panel plan-summary hidden" data-plan-summary><h3>Ringkasan</h3><div class="distance-row"><span>Total alokasi tamu</span><strong><span data-total-guests>0</span> orang</strong></div><div class="distance-row"><span>Estimasi valid</span><strong data-total-price>Rp0</strong></div><p class="muted" data-price-note></p><div class="form-group"><label>Catatan umum (opsional)</label><textarea class="form-control" data-general-notes placeholder="Contoh: membutuhkan water heater dan dekat Museum Angkut"></textarea></div><button class="btn btn-success w-full" type="button" data-plan-whatsapp>Lanjutkan ke WhatsApp</button><button class="btn btn-outline w-full" style="margin-top:9px" type="button" data-share-plan>Bagikan Rencana Menginap</button></aside></div></section>
<script>
{const list=document.querySelector('[data-plan-list]');list.innerHTML='<article class="plan-item skeleton-card"><div class="skeleton-image"></div><div>'+window.N2KLoading.lines('Memuat rencana',4)+'</div></article>';list.setAttribute('aria-busy','true');document.querySelector('[data-plan-placeholder]').classList.remove('hidden');}
</script>
<script src="<?= versioned_asset('js/plan.js') ?>"></script>

@endsection
