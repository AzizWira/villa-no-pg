@php
    $cardAvailable = ($villa['status'] ?? 'active') === 'active';
    $illustrated = str_starts_with($villa['primary_image'] ?? '', 'villas/illustration/');
@endphp

<article class="villa-card {{ $cardAvailable ? '' : 'is-unavailable' }}" data-villa-card="{{ (int) $villa['id'] }}">
    <a class="villa-image" href="{{ url('/villa/' . $villa['slug']) }}">
        <img data-n2k-image loading="lazy" decoding="async" src="{{ upload_url($villa['primary_image'] ?? null) }}" alt="{{ ($illustrated ? 'Foto ilustrasi - ' : '') . $villa['name'] }}">
        @if($illustrated)<span class="label-photo-illustration">Foto ilustrasi</span>@endif

        @unless($cardAvailable)
            <span class="label label-unavailable">Sementara Tidak Tersedia</span>
        @endunless

        @if($cardAvailable && !empty($villa['is_featured']))
            <span class="label label-featured">Pilihan N2K</span>
        @endif

        @if(!empty($villa['is_connection']))
            <span class="label label-connection">Connection</span>
        @endif
    </a>

    <div class="villa-body">
        <div class="villa-title-row">
            <div>
                <h3><a href="{{ url('/villa/' . $villa['slug']) }}">{{ $villa['name'] }}</a></h3>
                <p>{{ $villa['short_description'] ?? 'Villa nyaman di Kota Batu.' }}</p>
            </div>

            @if($cardAvailable)
                <button type="button" class="heart-btn" data-favorite-id="{{ (int) $villa['id'] }}" aria-label="Simpan favorit" aria-pressed="false" title="Simpan favorit"><svg data-favorite-icon viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.4 5.4 0 0 0-7.6 0L12 5.8l-1.2-1.2a5.4 5.4 0 0 0-7.6 7.6l1.2 1.2L12 21l7.6-7.6 1.2-1.2a5.4 5.4 0 0 0 0-7.6Z"/></svg></button>
            @endif
        </div>

        <div class="villa-meta">
            <span>{{ $villa['capacity'] ? $villa['capacity'].' tamu' : 'Kapasitas: konfirmasi admin' }}</span>
            <span>{{ $villa['bedrooms'] ? $villa['bedrooms'].' kamar' : 'Kamar: konfirmasi admin' }}</span>
            <span class="villa-rating"><span aria-hidden="true" class="rating-star">★</span> {{ number_format((float) ($villa['rating_avg'] ?? 0), 1) }}</span>
        </div>

        @if(!empty($villa['match_reasons']))
            <p class="villa-match-reasons muted">{{ implode(' · ', $villa['match_reasons']) }}</p>
        @endif
        <div class="villa-footer">
            <div>
                @if($cardAvailable)
                    <small>Mulai dari</small>
                    <strong>
                        {{ !empty($villa['starting_price']) && $villa['starting_price'] < 999999999
                            ? money($villa['starting_price']) . ' / malam'
                            : 'Harga belum ditentukan' }}
                    </strong>
                @else
                    <small>Status unit</small>
                    <strong>Sedang ditinjau</strong>
                @endif
            </div>

            <div class="card-actions">
                @if($cardAvailable)
                    <button type="button" class="icon-btn" data-compare-id="{{ (int) $villa['id'] }}" aria-label="Bandingkan" aria-pressed="false" title="Bandingkan"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h15m-4-4 4 4-4 4M20 16H5m4-4-4 4 4 4"/></svg></button>
                @endif
                <a class="btn {{ $cardAvailable ? 'btn-primary' : 'btn-outline' }} btn-sm" href="{{ url('/villa/' . $villa['slug']) }}">Lihat Detail</a>
            </div>
        </div>
    </div>
</article>
