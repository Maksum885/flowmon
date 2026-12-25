{{--
    Grafik garis satu seri, interaktif (crosshair + tooltip via public/js/flowmon.js).
    $c: title, points [[unix, value]], unit, dec (sumbu), tipdec (tooltip), ymin, ymax|null,
        lines [[value, label]] garis acuan horizontal, vlines [[unix, label]] garis acuan vertikal,
        desc (opsional, penjelasan singkat), id (opsional)
    $t0, $t1: rentang waktu; $bsec: lebar interval (untuk memutus garis saat data hilang);
    $xfmt: format label sumbu X; $tz: zona waktu tampilan
--}}
@php
    $W = $c['w'] ?? 740; $H = $c['h'] ?? 230;
    $x0 = 52; $x1 = $W - 64; $y0 = 18; $y1 = $H - 42;
    $vals = array_column($c['points'], 1);
    $unit = $c['unit'] ?? '';
    $dec = $c['dec'] ?? 0;
    $tipDec = $c['tipdec'] ?? $dec;
    $lo = $c['ymin'] ?? 0;
    $refVals = array_map(fn ($l) => (float) $l[0], $c['lines'] ?? []);
    $hi = $c['ymax'] ?? ($vals ? max(max($vals) * 1.12, $lo + 1) : $lo + 1);
    // round tick step (1, 2, 2.5, 5 × 10ⁿ) so axis labels are clean numbers
    $span = max($hi - $lo, 1e-9);
    $step = pow(10, floor(log10($span / 4)));
    foreach ([1, 2, 2.5, 5, 10] as $m) { if ($span / 4 <= $step * $m) { $step *= $m; break; } }
    if (!isset($c['ymax'])) { $hi = $lo + ceil($span / $step) * $step; }
    $ticks = [];
    for ($v = ceil($lo / $step) * $step; $v <= $hi + 1e-9; $v += $step) { $ticks[] = round($v, 6); }
    $tickDec = $step < 1 ? max($dec, (int) ceil(-log10($step))) : 0;
    $sx = fn ($t) => round($x0 + ($t - $t0) / max(1, $t1 - $t0) * ($x1 - $x0), 1);
    $sy = fn ($v) => round($y1 - ($v - $lo) / max(1e-9, $hi - $lo) * ($y1 - $y0), 1);
    $fmtV = fn ($v, $d) => number_format($v, $d, '.', ',') . ($unit === '' ? '' : ($unit === '%' ? ' %' : ' ' . $unit));
    $fmtT = fn ($t) => \Carbon\Carbon::createFromTimestamp($t, $tz)->locale(app()->getLocale())->translatedFormat('D j M · H:i');

    $segs = []; $cur = []; $prev = null; $pts = [];
    foreach ($c['points'] as [$t, $v]) {
        if ($prev !== null && $t - $prev > $bsec * 3) { $segs[] = $cur; $cur = []; }
        $cur[] = [$sx($t), $sy($v)];
        $pts[] = [$sx($t), $sy($v), $fmtT($t), $fmtV($v, $tipDec)];
        $prev = $t;
    }
    if ($cur) { $segs[] = $cur; }
    $last = $c['points'] ? end($c['points']) : null;
    $id = $c['id'] ?? 'c' . substr(md5($c['title']), 0, 6);
@endphp
<div class="card-head" style="align-items:flex-start">
    <div>
        <div class="lbl">{{ $c['title'] }}</div>
        @if (!empty($c['desc']))<p class="desc">{{ $c['desc'] }}</p>@endif
    </div>
    @if (!empty($c['lines']))
        <span class="legend"><i class="ref"></i> {{ __('limit') }}</span>
    @endif
</div>
@if ($vals)
<div class="chart">
<svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" tabindex="0"
     aria-label="{{ $c['title'] }}. {{ __('Latest') }} {{ $fmtV($last[1], $tipDec) }}. {{ __('Use arrow keys to read values.') }}"
     data-chart='@json(['y0' => $y0, 'y1' => $y1, 'pts' => $pts])'>
    @foreach ($ticks as $v)
        <line x1="{{ $x0 }}" y1="{{ $sy($v) }}" x2="{{ $x1 }}" y2="{{ $sy($v) }}" stroke="var(--grid)" stroke-width="1"/>
        <text class="ax" x="{{ $x0 - 8 }}" y="{{ $sy($v) + 4 }}" text-anchor="end">{{ number_format($v, $tickDec, '.', ',') }}</text>
    @endforeach
    @for ($i = 0; $i <= 4; $i++)
        @php $t = $t0 + ($t1 - $t0) * $i / 4; @endphp
        <text class="ax" x="{{ $sx($t) }}" y="{{ $y1 + 22 }}" text-anchor="{{ $i === 0 ? 'start' : ($i === 4 ? 'end' : 'middle') }}">{{ \Carbon\Carbon::createFromTimestamp($t, $tz)->locale(app()->getLocale())->translatedFormat($xfmt) }}</text>
    @endfor
    @foreach ($c['vlines'] ?? [] as [$vt, $vl])
        @if ($vt > $t0 && $vt < $t1)
            <line x1="{{ $sx($vt) }}" y1="{{ $y0 }}" x2="{{ $sx($vt) }}" y2="{{ $y1 }}" stroke="var(--ink-2)" stroke-width="1.5" stroke-dasharray="6 4"/>
            <text class="ref-label" x="{{ $sx($vt) + 6 }}" y="{{ $y0 + 10 }}">{{ $vl }}</text>
        @endif
    @endforeach
    @foreach ($segs as $s)
        @if (count($s) > 1)
            <path d="M{{ $s[0][0] }},{{ $y1 }} L{{ collect($s)->map(fn ($p) => $p[0] . ',' . $p[1])->implode(' L') }} L{{ end($s)[0] }},{{ $y1 }} Z" fill="var(--series-wash)"/>
            <polyline fill="none" stroke="var(--series)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" points="{{ collect($s)->map(fn ($p) => $p[0] . ',' . $p[1])->implode(' ') }}"/>
        @else
            <circle cx="{{ $s[0][0] }}" cy="{{ $s[0][1] }}" r="3" fill="var(--series)"/>
        @endif
    @endforeach
    @foreach ($c['lines'] ?? [] as [$lv, $ll])
        @if ($lv >= $lo && $lv <= $hi)
            <line x1="{{ $x0 }}" y1="{{ $sy($lv) }}" x2="{{ $x1 }}" y2="{{ $sy($lv) }}" stroke="var(--ink-2)" stroke-width="1.5" stroke-dasharray="6 4"/>
            <text class="ref-label" x="{{ $x0 + 6 }}" y="{{ $sy($lv) - 5 }}">{{ $ll }} {{ number_format($lv, $dec, '.', ',') }}</text>
        @endif
    @endforeach
    {{-- last value: dot with surface ring + direct label --}}
    <circle cx="{{ $sx($last[0]) }}" cy="{{ $sy($last[1]) }}" r="4.5" fill="var(--series)" stroke="var(--surface)" stroke-width="2"/>
    <text class="end-label" x="{{ min($sx($last[0]) + 8, $W - 2) }}" y="{{ $sy($last[1]) + 4 }}" @if ($sx($last[0]) > $x1 - 10) text-anchor="start" @endif>{{ number_format($last[1], $tipDec, '.', ',') }}</text>
</svg>
</div>
<details class="datatable">
    <summary>@include('partials.icon', ['name' => 'table', 'size' => 15]) {{ __('Data table') }}</summary>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th scope="col">{{ __('Time') }}</th><th scope="col" class="r">{{ $c['title'] }}</th></tr></thead>
            <tbody>
            @foreach (array_reverse($c['points']) as [$t, $v])
                <tr class="num"><td>{{ $fmtT($t) }}</td><td class="r">{{ $fmtV($v, $tipDec) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</details>
@else
<div class="empty">{{ __('No data in this period.') }}</div>
@endif
