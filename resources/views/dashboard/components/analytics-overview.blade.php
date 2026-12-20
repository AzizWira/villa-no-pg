@php
    $totals = $report['totals'];
    $trend = $report['trend'];
    $series = [
        ['key'=>'views','label'=>'Kunjungan villa','color'=>'var(--chart-blue)','class'=>'chart-blue'],
        ['key'=>'unique_visitors','label'=>'Pengunjung unik','color'=>'var(--chart-violet)','class'=>'chart-violet'],
        ['key'=>'whatsapp','label'=>'Klik WhatsApp','color'=>'var(--chart-green)','class'=>'chart-green'],
    ];
    $peak = max(0, ...array_map(fn($row) => max($row['views'],$row['unique_visitors'],$row['whatsapp']), $trend));
    $step = max(1, (int)ceil($peak / 4));
    $ceiling = $step * 4;
    $x = fn($index) => 42 + ($index * 468 / max(1,count($trend)-1));
    $y = fn($value) => 174 - ($value / $ceiling * 146);
    $labelStep = max(1,(int)ceil((count($trend)-1)/5));
    $interactions = [
        ['label'=>'Favorit','count'=>$totals['favorites'],'color'=>'#8b5cf6'],
        ['label'=>'Bandingkan','count'=>$totals['comparisons'],'color'=>'#2563eb'],
        ['label'=>'Rencana menginap','count'=>$totals['plans'],'color'=>'#d97706'],
        ['label'=>'WhatsApp','count'=>$totals['whatsapp'],'color'=>'#15946a'],
        ['label'=>'OTA','count'=>$totals['ota'],'color'=>'#e14b5a'],
    ];
    $interactionTotal = array_sum(array_column($interactions,'count'));
    $segments = [];
    $offset = 0;
    foreach ($interactions as $item) {
        if (!$item['count'] || !$interactionTotal) continue;
        $next = $offset + $item['count'] * 100 / $interactionTotal;
        $segments[] = $item['color'].' '.$offset.'% '.$next.'%';
        $offset = $next;
    }
    $donut = $segments ? 'conic-gradient('.implode(', ',$segments).')' : 'var(--surface-2)';
    $viewBars = collect($chartUnits)->map(fn($row)=>['label'=>$row['name'],'value'=>(int)$row['views_count']])->all();
    $waBars = collect($chartUnits)->map(fn($row)=>['label'=>$row['name'],'value'=>(int)$row['whatsapp_count']])->all();
@endphp

<div class="analytics-metrics">
    @foreach([
        ['label'=>'Kunjungan villa','key'=>'views','icon'=>'eye','tone'=>'blue'],
        ['label'=>'Pengunjung unik','key'=>'unique_visitors','icon'=>'users','tone'=>'violet'],
        ['label'=>'Klik WhatsApp','key'=>'whatsapp','icon'=>'message','tone'=>'green'],
        ['label'=>'Klik OTA','key'=>'ota','icon'=>'external','tone'=>'rose'],
    ] as $metric)
        <div class="analytics-metric">
            <div class="analytics-metric-icon {{ $metric['tone'] }}">@include('components.nav-icon',['icon'=>$metric['icon']])</div>
            <div>
                <span>{{ $metric['label'] }}</span>
                <strong>{{ number_format($totals[$metric['key']],0,',','.') }}</strong>
            </div>
        </div>
    @endforeach
</div>
<div class="analytics-grid analytics-overview">
    <section class="analytics-card analytics-trend-card">
        <div class="analytics-card-heading">
            <h3>Tren kunjungan dan minat</h3>
            <p>{{ $report['monthly'] ? 'Per bulan' : 'Per hari' }} · {{ $report['from']->locale('id')->translatedFormat('d M Y') }} – {{ $report['to']->locale('id')->translatedFormat('d M Y') }}</p>
        </div>
        <div class="analytics-legend">
            @foreach($series as $item)
                <span><i class="{{ $item['class'] }}"></i>{{ $item['label'] }}</span>
            @endforeach
        </div>
        @if($peak > 0)
        <svg class="analytics-line-chart" data-analytics-line viewBox="0 0 526 212" role="group" aria-label="Grafik kunjungan villa, pengunjung unik, dan klik WhatsApp per periode">
            @for($i=0;$i<=4;$i++)
                @php $tick=$step*$i; $tickY=$y($tick); @endphp
                <line x1="42" x2="510" y1="{{ $tickY }}" y2="{{ $tickY }}" class="chart-gridline"/>
                <text x="34" y="{{ $tickY + 4 }}" text-anchor="end" class="chart-tick">{{ number_format($tick,0,',','.') }}</text>
            @endfor
            @foreach($trend as $index=>$row)
                @if($index===0 || $index===count($trend)-1 || ($index % $labelStep===0 && $index + $labelStep < count($trend)))
                    <text x="{{ $x($index) }}" y="198" text-anchor="{{ $index===0?'start':($index===count($trend)-1?'end':'middle') }}" class="chart-tick">{{ $row['label'] }}</text>
                @endif
            @endforeach
            @foreach($series as $item)
                <polyline points="{{ implode(' ',array_map(fn($index,$row)=>$x($index).','.$y($row[$item['key']]),array_keys($trend),$trend)) }}" fill="none" stroke="{{ $item['color'] }}" stroke-width="2.3" @if($item['key']==='unique_visitors') stroke-dasharray="5 4" @endif stroke-linejoin="round" stroke-linecap="round"/>
                @foreach($trend as $index=>$row)
                    <circle cx="{{ $x($index) }}" cy="{{ $y($row[$item['key']]) }}" r="{{ count($trend)>14?2:3 }}" fill="{{ $item['color'] }}">
                        <title>{{ $row['label'] }} · {{ $item['label'] }}: {{ $row[$item['key']] }}</title>
                    </circle>
                @endforeach
            @endforeach
            @foreach($trend as $index=>$row)
                @php
                    $left = $index === 0 ? 42 : ($x($index-1)+$x($index))/2;
                    $right = $index === count($trend)-1 ? 510 : ($x($index)+$x($index+1))/2;
                    $details = [$row['label']];
                    foreach ($series as $item) $details[] = $item['label'].': '.number_format($row[$item['key']],0,',','.');
                @endphp
                <rect x="{{ $left }}" y="20" width="{{ $right-$left }}" height="159" class="analytics-chart-hit" tabindex="0" role="button" aria-label="{{ implode(', ',$details) }}" data-chart-tooltip="{{ implode("\n",$details) }}" data-chart-x="{{ $x($index) }}"/>
            @endforeach
            <line class="analytics-chart-guide" x1="0" x2="0" y1="20" y2="174" visibility="hidden"/>
        </svg>
        @else
            <div class="analytics-empty analytics-trend-empty">Belum ada kunjungan atau klik WhatsApp pada periode ini.</div>
        @endif
        <p class="analytics-note">Pengunjung unik pada setiap titik dihitung per {{ $report['monthly'] ? 'bulan' : 'hari' }}. Total pengunjung unik menggunakan token browser berbeda selama seluruh periode.</p>
    </section>
    <section class="analytics-card">
        <div class="analytics-card-heading">
            <h3>Komposisi interaksi</h3>
            <p>Aktivitas minat pelanggan dalam periode terpilih.</p>
        </div>
        <div class="analytics-donut" style="background:{{ $donut }}" data-analytics-donut="{{ json_encode($interactions) }}" role="img" aria-label="Total {{ $interactionTotal }} interaksi">
            <div><strong>{{ number_format($interactionTotal,0,',','.') }}</strong><span>Total interaksi</span></div>
        </div>
        <div class="analytics-donut-legend">
            @foreach($interactions as $item)
                <div tabindex="0" role="button" data-chart-tooltip="{{ $item['label'] }}: {{ number_format($item['count'],0,',','.') }} · {{ $interactionTotal ? number_format($item['count']*100/$interactionTotal,1,',','.') : '0' }}%" aria-label="{{ $item['label'] }}, {{ $item['count'] }} interaksi"><span><i style="background:{{ $item['color'] }}"></i>{{ $item['label'] }}</span><strong>{{ number_format($item['count'],0,',','.') }}</strong></div>
            @endforeach
        </div>
    </section>
</div>
<div class="analytics-grid">
    @include('dashboard.components.analytics-bars',['title'=>'Villa paling banyak dilihat','subtitle'=>'Lima unit berdasarkan jumlah kunjungan.','rows'=>$viewBars,'limit'=>5])
    @include('dashboard.components.analytics-bars',['title'=>'Villa paling banyak diklik ke WhatsApp','subtitle'=>'Lima unit berdasarkan klik kontak admin.','rows'=>$waBars,'limit'=>5,'color'=>'green'])
</div>
