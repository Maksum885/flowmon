{{--
    Grafik batang volume (per jam / per hari), interaktif lewat public/js/flowmon.js.
    $bars: [['label' => '09', 'v' => float|null, 'tip' => '24 Des 09:00–10:00', 'dim' => bool, 'href' => ?string], ...]
    $avg: garis rata-rata (opsional), $w/$h: ukuran kanvas, $every: label sumbu X tiap n batang,
    $title: untuk aria-label & tabel data.
--}}
@php
    $W = $w ?? 1100; $H = $h ?? 260; $x0 = 56; $x1 = $W - 16; $y0 = 22; $y1 = $H - 40;
    $vals = array_values(array_filter(array_column($bars, 'v'), fn ($v) => $v !== null));
    $max = max(0.001, $vals ? max($vals) : 0, $avg ?? 0);
    $step = pow(10, floor(log10($max / 4)));
    foreach ([1, 2, 2.5, 5, 10] as $m) { if ($max / 4 <= $step * $m) { $step *= $m; break; } }
    $hi = ceil($max / $step) * $step;
    $tickDec = $step < 1 ? (int) ceil(-log10($step)) : 0;
    $n = max(1, count($bars));
    $band = ($x1 - $x0) / $n;
    $bw = min(28, $band * 0.68);
    $sy = fn ($v) => round($y1 - $v / $hi * ($y1 - $y0), 1);
    $every = $every ?? max(1, (int) ceil($n / 12));
    $fmt = fn ($v) => number_format($v, $v >= 100 ? 1 : 2, '.', ',');
    $maxI = null;
    foreach ($bars as $i => $b) { if ($b['v'] !== null && ($maxI === null || $b['v'] > $bars[$maxI]['v'])) { $maxI = $i; } }
    $lastI = null;
    foreach ($bars as $i => $b) { if ($b['v'] !== null) { $lastI = $i; } }
    $pts = [];
    foreach ($bars as $i => $b) {
        $cx = round($x0 + $band * ($i + 0.5), 1);
        $pts[] = [$cx, $b['v'] === null ? $y1 : $sy(max(0, $b['v'])), $b['tip'], $b['v'] === null ? __('No data') : $fmt($b['v']) . ' m³'];
    }
@endphp
@if ($vals)
<div class="chart">
<svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" tabindex="0" aria-label="{{ $title ?? '' }}. {{ __('Use arrow keys to read values.') }}"
     data-chart="{{ json_encode(['y0' => $y0, 'y1' => $y1, 'pts' => $pts, 'bar' => true]) }}">
    @for ($v = 0; $v <= $hi + 1e-9; $v += $step)
        <line x1="{{ $x0 }}" y1="{{ $sy($v) }}" x2="{{ $x1 }}" y2="{{ $sy($v) }}" stroke="var(--grid)" stroke-width="1"/>
        <text class="ax" x="{{ $x0 - 8 }}" y="{{ $sy($v) + 4 }}" text-anchor="end">{{ number_format($v, $tickDec, '.', ',') }}</text>
    @endfor
    @foreach ($bars as $i => $b)
        @php $cx = $x0 + $band * ($i + 0.5); $l = round($cx - $bw / 2, 1); $r = round($cx + $bw / 2, 1); @endphp
        @if (!empty($b['href']))<a href="{{ $b['href'] }}" tabindex="-1">@endif
        <rect x="{{ round($x0 + $band * $i, 1) }}" y="{{ $y0 }}" width="{{ round($band, 1) }}" height="{{ $y1 - $y0 }}" fill="transparent"/>
        @if ($b['v'] === null)
            <rect x="{{ $l }}" y="{{ $y1 - 3 }}" width="{{ round($bw, 1) }}" height="3" rx="1.5" fill="var(--line)"/>
        @elseif ($b['v'] > 0)
            @php $top = $sy($b['v']); $hgt = $y1 - $top; $rr = min(4, $hgt); @endphp
            <path class="bar-mark" d="M{{ $l }},{{ $y1 }} V{{ $top + $rr }} Q{{ $l }},{{ $top }} {{ $l + $rr }},{{ $top }} H{{ $r - $rr }} Q{{ $r }},{{ $top }} {{ $r }},{{ $top + $rr }} V{{ $y1 }} Z"
                  fill="var(--series)" @if (!empty($b['dim'])) fill-opacity=".45" @endif/>
        @endif
        @if (!empty($b['href']))</a>@endif
        @if ($i % $every === 0 || $i === $n - 1)
            <text class="ax" x="{{ round($cx, 1) }}" y="{{ $y1 + 20 }}" text-anchor="middle">{{ $b['label'] }}</text>
        @endif
        @if (($i === $maxI || $i === $lastI) && $b['v'] !== null)
            <text class="end-label" x="{{ round($cx, 1) }}" y="{{ $sy(max(0, $b['v'])) - 7 }}" text-anchor="middle">{{ $fmt($b['v']) }}</text>
        @endif
    @endforeach
    @if (!empty($avg))
        <line x1="{{ $x0 }}" y1="{{ $sy($avg) }}" x2="{{ $x1 }}" y2="{{ $sy($avg) }}" stroke="var(--ink-2)" stroke-width="1.5" stroke-dasharray="6 4"/>
        <text class="ref-label" x="{{ $x0 + 6 }}" y="{{ $sy($avg) - 6 }}">{{ __('Average') }} {{ $fmt($avg) }}</text>
    @endif
    <line x1="{{ $x0 }}" y1="{{ $y1 }}" x2="{{ $x1 }}" y2="{{ $y1 }}" stroke="var(--ink-3)" stroke-width="1"/>
</svg>
</div>
<details class="datatable">
    <summary>@include('partials.icon', ['name' => 'table', 'size' => 15]) {{ __('Data table') }}</summary>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th scope="col">{{ __('Time') }}</th><th scope="col" class="r">{{ __('Volume') }} (m³)</th></tr></thead>
            <tbody>
            @foreach (array_reverse($bars) as $b)
                <tr class="num"><td>{{ $b['tip'] }}</td><td class="r">{{ $b['v'] === null ? __('No data') : number_format($b['v'], 3, '.', ',') }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</details>
@else
<div class="empty">{{ __('No data in this period.') }}</div>
@endif
