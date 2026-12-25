@extends('layouts.app', ['title' => __('Overview'), 'live' => 15])
@use('App\Support\Display', 'D')
@php
    $multi = $meters->count() > 1;
    $lc = app()->getLocale();
    $vol = fn ($v) => $v === null ? D::DASH : number_format((float) $v, 2, '.', ',');
@endphp
@section('content')
<div class="head">
    <h1>{{ __('Overview') }}</h1>
</div>

@if ($overview)
    <div class="meters grid{{ count($overview) >= 3 ? (count($overview) >= 4 ? '4' : '3') : '2' }}">
        @foreach ($overview as $o)
            @php
                $sel = $o['meter']->id === $meter->id;
                $st = !$o['last'] ? 'info' : ($o['online'] ? 'ok' : 'bad');
            @endphp
            <a @class(['card', 'mcard', 'st-' . $st, 'is-selected' => $sel]) href="{{ route('ringkasan', ['meter' => $o['meter']->id]) }}" @if ($sel) aria-current="true" @endif>
                <div class="card-head" style="margin:0">
                    <div class="name">{{ $o['meter']->name }}</div>
                    <span class="pill {{ $st }}">{{ ['info' => __('No data'), 'ok' => __('Online'), 'bad' => __('Offline')][$st] }}</span>
                </div>
                <div class="k">{{ __('Water out today') }}</div>
                <div class="v">{{ $vol($o['volume']) }} <small>m³</small></div>
                <div class="foot">
                    <span>{{ __('Flow') }} <b>{{ D::num($o['last']?->flow_rate, 2) }}</b> m³/h</span>
                    <span>·</span>
                    <span>{{ $o['last'] ? $o['ageText'] : __('Waiting for data') }}</span>
                </div>
            </a>
        @endforeach
    </div>
    <h2 class="meter-title">{{ $meter->name }}</h2>
@endif

@if (!$last)
    <div class="card" style="margin-bottom:16px">
        <div class="empty" style="padding:6px 0">{{ __('No data yet. Readings appear here as soon as the R40A sends them.') }}</div>
    </div>
@endif

<div class="ov-top">
    {{-- Utama: air keluar hari ini --}}
    <section class="card hero">
        <div class="card-head">
            <div class="lbl">{{ __('Water out today') }} @include('partials.help', ['text' => __('Net volume since the start of today: forward minus reverse flow.')])</div>
            @if (!$last)
                <span class="pill info">{{ __('Waiting') }}</span>
            @elseif ($online)
                <span class="pill ok live-dot">{{ __('Live') }}</span>
            @else
                <span class="pill bad">{{ __('Offline') }}</span>
            @endif
        </div>
        <div class="hero-num">{{ $vol($runningVolume) }}<small>m³</small></div>
        <div class="bar" role="progressbar" aria-label="{{ __('Day progress') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}"><div style="width:{{ $progress }}%"></div></div>
        <div class="hero-range">
            <span>{{ $start->copy()->locale($lc)->translatedFormat('j M H:i') }}</span>
            <span>{{ $windowEndLabel }}</span>
        </div>
        <div class="hero-stats">
            <div>
                <div class="k">{{ __('This hour') }}</div>
                <div class="v">{{ $vol($thisHour) }} <small>m³</small></div>
            </div>
            <div>
                <div class="k">{{ __('Yesterday') }}</div>
                <div class="v">{{ $vol($yesterday?->volume_m3) }} <small>m³</small></div>
            </div>
            <div>
                <div class="k">{{ __('7-day average') }}</div>
                <div class="v">{{ $vol($avg7) }} <small>m³</small></div>
            </div>
        </div>
    </section>

    {{-- Totalizer net seperti layar meter --}}
    <section class="card totalizer">
        <div class="card-head">
            <div class="lbl">{{ __('Net totalizer') }} @include('partials.help', ['text' => __('The meter\'s running total: forward minus reverse. Same number as on the converter display.')])</div>
            <span class="muted" style="font-size:12.5px">{{ $last ? D::agoFrom($last->measured_at) : '' }}</span>
        </div>
        <div class="lcd" aria-label="{{ __('Net totalizer') }}">
            <span class="lcd-val">{{ $netTotal === null ? D::DASH : number_format($netTotal, 3, '.', ',') }}</span><span class="lcd-unit">m³</span>
        </div>
        <dl class="kv">
            <div><dt>{{ __('Forward') }}</dt><dd>{{ D::num($last?->pos_total, 3) }} <small>m³</small></dd></div>
            <div><dt>{{ __('Reverse') }}</dt><dd>{{ D::num($last?->neg_total, 3) }} <small>m³</small></dd></div>
            <div><dt>{{ __('Flow rate now') }}</dt><dd>{{ D::num($last?->flow_rate, 2) }} <small>m³/h</small></dd></div>
        </dl>
    </section>
</div>

<div class="split">
    <div class="stack">
    <section class="card">
        <div class="card-head">
            <div>
                <h3 class="ctitle">{{ __('Water out per hour') }}</h3>
                <div class="sub">{{ __('Today, from :t', ['t' => $start->format('H:i')]) }} · m³</div>
            </div>
        </div>
        @include('partials.barchart', ['bars' => $hourly, 'title' => __('Water out per hour'), 'w' => 760, 'h' => 250, 'every' => 2])
    </section>
<section class="card">
    <div class="card-head">
        <div>
            <h3 class="ctitle">{{ __('Water out per day') }}</h3>
            <div class="sub">{{ __('Last 14 days') }} · m³ · {{ __('click a day for its hourly detail') }}</div>
        </div>
        <a class="btn sec sm" href="{{ route('pemakaian', ['meter' => $meter?->id]) }}">{{ __('All days') }} @include('partials.icon', ['name' => 'arrow', 'size' => 15])</a>
    </div>
    @include('partials.barchart', ['bars' => $daily, 'title' => __('Water out per day'), 'avg' => $avg7, 'w' => 760, 'h' => 250, 'every' => 2])
    <div class="actions" style="margin-top:6px;gap:16px">
        <span class="legend"><i style="height:10px;width:10px;border-radius:2px"></i> {{ __('Complete day') }}</span>
        <span class="legend"><i style="height:10px;width:10px;border-radius:2px;opacity:.45"></i> {{ __('Today / incomplete') }}</span>
        @if ($avg7)<span class="legend"><i class="ref"></i> {{ __('7-day average') }}</span>@endif
    </div>
</section>
    </div>
    <div class="stack">
        <section class="card">
            <div class="card-head">
                <h3 class="ctitle">{{ __('Meter health') }}</h3>
                @if ($last)
                    <span class="pill {{ $healthOk ? 'ok' : 'warn' }}">{{ $healthOk ? __('Healthy') : __('Check meter') }}</span>
                @endif
            </div>
            @if ($checks)
                <ul class="checks">
                    @foreach ($checks as [$name, $state, $text])
                        <li>
                            <span class="what">{{ $name }}<small>{{ $text }}</small></span>
                            <span class="pill {{ $state }}">{{ ['ok' => 'OK', 'warn' => __('Check'), 'bad' => __('Problem'), 'info' => 'n/a'][$state] }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="empty">{{ __('No data yet.') }}</div>
            @endif
            <a class="link" href="{{ route('kesehatan', ['meter' => $meter?->id]) }}">{{ __('Details') }} @include('partials.icon', ['name' => 'arrow', 'size' => 15])</a>
        </section>
        <section class="card">
            <div class="card-head">
                <h3 class="ctitle">{{ __('Alerts') }}</h3>
                @if ($alertTotal > 0)<span class="pill warn">{{ $alertTotal }}</span>@endif
            </div>
            <div class="alist">
                @forelse ($alerts as $a)
                    <div class="a">
                        <span @class(['adot', 'done' => $a->closed_at]) title="{{ $a->closed_at ? __('Ended') : __('Ongoing') }}"></span>
                        <div style="min-width:0">
                            <b>{{ \App\Support\AlertRuleCatalog::name($a->rule->code, $a->rule->name) }}</b>
                            <span class="sub">@if ($multi && $a->meter){{ $a->meter->name }} · @endif<span class="nowrap">{{ D::alertDuration($a) }}</span></span>
                        </div>
                    </div>
                @empty
                    <div class="allclear">@include('partials.icon', ['name' => 'check', 'size' => 22]) {{ __('All clear') }}</div>
                @endforelse
            </div>
            @if ($alertTotal > 0)
                <a class="link" href="{{ route('alert') }}">{{ __('View all alerts') }} @include('partials.icon', ['name' => 'arrow', 'size' => 15])</a>
            @endif
        </section>
    </div>
</div>

@endsection
