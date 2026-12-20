@php
    $values = collect($rows)->filter(fn($row) => (int)($row['value'] ?? 0) > 0)
        ->sortByDesc('value')->take($limit ?? 8)->values();
    $max = max(1, (int)$values->max('value'));
@endphp
<section class="analytics-card">
    <div class="analytics-card-heading">
        <h3>{{ $title }}</h3>
        @if(!empty($subtitle)) <p>{{ $subtitle }}</p> @endif
    </div>
    @if($values->isNotEmpty())
        <div class="analytics-bars">
            @foreach($values as $row)
                <div class="analytics-bar-row" tabindex="0" role="button" data-chart-tooltip="{{ $row['label'] }}: {{ number_format((int)$row['value'],0,',','.') }}" aria-label="{{ $row['label'] }}, {{ $row['value'] }}">
                    <span class="analytics-bar-label">{{ $row['label'] }}</span>
                    <strong>{{ number_format((int)$row['value'], 0, ',', '.') }}</strong>
                    <div class="analytics-bar-track" aria-hidden="true">
                        <div class="analytics-bar-value {{ $color ?? 'blue' }}" style="width:{{ (int)$row['value'] / $max * 100 }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="analytics-empty"><span>Belum ada aktivitas pada periode ini.</span></div>
    @endif
</section>
