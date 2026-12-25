@extends('layouts.app', ['title' => __('Flow Charts'), 'live' => 60])
@section('content')
<div class="head">
    <div class="title">
        <div>
            <h1>{{ __('Flow Charts') }}{{ $meters->count() > 1 && $meter ? ' · ' . $meter->name : '' }}</h1>
            <div class="sub">{{ __('Average per :n', ['n' => __($cfg['every'])]) }}</div>
        </div>
    </div>
    <div class="actions">
        @include('partials.meterpicker')
        <nav class="seg" aria-label="{{ __('Time range') }}">
            @foreach ($ranges as $k => $label)
                <a @class(['on' => $key === $k]) href="{{ route('grafik', ['r' => $k, 'meter' => $meter?->id]) }}" @if ($key === $k) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</div>
<div class="stack">
    @foreach ($charts as $i => $c)
        <div class="card">
            @include('partials.linechart', ['c' => $c + ['id' => 'g' . $i, 'w' => 1100, 'h' => 250], 't0' => $t0, 't1' => $t1, 'bsec' => $cfg['bsec'], 'xfmt' => $cfg['fmt'], 'tz' => $tz])
        </div>
    @endforeach
</div>
@endsection
