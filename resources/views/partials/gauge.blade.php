{{--
    Indikator batang: nilai, zona normal (hijau muda), garis batas alert, warna isi sesuai status.
    $value, $min, $max, $zone [from, to]|null, $tick (batas alert)|null, $state ok|warn|bad|null, $scale [kiri, kanan]
--}}
@php
    $pct = fn ($v) => max(0, min(100, ($v - $min) / max(1e-9, $max - $min) * 100));
    $hasV = $value !== null;
@endphp
<div class="gauge" role="img" aria-label="{{ $label ?? '' }}: {{ $hasV ? $value : __('No data') }}">
    <div class="gauge-track">
        @if (!empty($zone))
            <div class="gauge-zone" style="left:{{ $pct($zone[0]) }}%;width:{{ $pct($zone[1]) - $pct($zone[0]) }}%"></div>
        @endif
        @if ($hasV && empty($marker))
            <div class="gauge-fill {{ $state ?? '' }}" style="width:{{ $pct((float) $value) }}%"></div>
        @endif
        @if (isset($tick))
            <div class="gauge-tick" style="left:{{ $pct($tick) }}%" title="{{ __('Alert limit') }} {{ $tick }}"></div>
        @endif
        @if ($hasV && !empty($marker))
            <div class="gauge-mark" style="left:{{ $pct((float) $value) }}%"></div>
        @endif
    </div>
    <div class="gauge-scale"><span>{{ $scale[0] ?? $min }}</span><span>{{ $scale[1] ?? $max }}</span></div>
</div>
