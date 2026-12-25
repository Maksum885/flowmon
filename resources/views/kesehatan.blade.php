@extends('layouts.app', ['title' => __('Meter Health'), 'live' => 15])
@use('App\Support\Display', 'D')
@use('App\Support\AlertRuleCatalog', 'Rules')
@php
    $q = $last?->signal_quality;
    $qState = $q === null ? null : ((float) $q >= $limits['q'] ? 'ok' : 'warn');
    $tr = $last?->time_ratio;
    $trState = $tr === null ? null : (((float) $tr >= $limits['trMin'] && (float) $tr <= $limits['trMax']) ? 'ok' : 'warn');
    $weak = $limits['weak'];
    $sigState = fn ($v) => $v === null ? null : ($weak !== null && (float) $v < (float) $weak ? 'warn' : 'ok');
    $err = $last?->error_code;
    $label = ['ok' => __('Normal'), 'warn' => __('Check'), 'bad' => __('Problem')];
@endphp
@section('content')
<div class="head">
    <div class="title">
        <div>
            <h1>{{ __('Meter Health') }}{{ $meters->count() > 1 && $meter ? ' · ' . $meter->name : '' }}</h1>
            <div class="sub">@include('partials.icon', ['name' => 'clock', 'size' => 13]) {{ $last ? D::agoFrom($last->measured_at) : __('No data yet') }}</div>
        </div>
    </div>
    <div class="actions">@include('partials.meterpicker')</div>
</div>

<div class="grid2">
    <div class="card toned tone-blue">
        <div class="card-head">
            <div class="left"><span class="tile">@include('partials.icon', ['name' => 'signal', 'size' => 21])</span>
            <div class="lbl">{{ __('Signal quality') }} @include('partials.help', ['text' => __('How clearly the two ultrasonic sensors hear each other (0–99). Low values usually mean air bubbles, dirt, or loose sensors.')])</div></div>
            @if ($qState)<span class="pill {{ $qState }}">{{ $label[$qState] }}</span>@endif
        </div>
        <div class="num mid">{{ D::num($q, 0) }}<small>/ 99</small></div>
        @include('partials.gauge', ['label' => __('Signal quality'), 'value' => $q, 'min' => 0, 'max' => 99, 'zone' => [$limits['q'], 99], 'tick' => $limits['q'], 'state' => $qState, 'scale' => ['0', '99']])
        <p class="desc">24 {{ __('h') }}: {{ __('avg') }} {{ D::num($s->q_avg, 0) }} · {{ __('lowest') }} {{ D::num($s->q_min, 0) }}</p>
    </div>

    <div class="card toned tone-orange">
        <div class="card-head">
            <div class="left"><span class="tile">@include('partials.icon', ['name' => 'timer', 'size' => 21])</span>
            <div class="lbl">{{ __('Time ratio') }} @include('partials.help', ['text' => __('Compares the measured sound travel time with the expected one. Close to 100 % means the sensors and pipe settings are correct.')])</div></div>
            @if ($trState)<span class="pill {{ $trState }}">{{ $label[$trState] }}</span>@endif
        </div>
        <div class="num mid">{{ D::num($tr, 2) }}@if ($tr !== null)<small>%</small>@endif</div>
        @include('partials.gauge', ['label' => __('Time ratio'), 'value' => $tr, 'min' => 90, 'max' => 110, 'zone' => [$limits['trMin'], $limits['trMax']], 'marker' => true, 'scale' => ['90 %', '110 %']])
        <p class="desc">24 {{ __('h') }}: {{ D::num($s->t_min, 2) }} – {{ D::num($s->t_max, 2) }} %</p>
    </div>

    <div class="card toned tone-teal">
        <div class="card-head">
            <div class="left"><span class="tile">@include('partials.icon', ['name' => 'wave', 'size' => 21])</span>
            <div class="lbl">{{ __('Signal strength') }} @include('partials.help', ['text' => __('Strength of the sound received by each sensor, on the same 0–99.9 scale as the converter display. Both should be high and similar.')])</div></div>
        </div>
        <div class="grid2" style="margin:0;gap:20px">
            @foreach ([[__('Upstream'), $last?->signal_up], [__('Downstream'), $last?->signal_down]] as [$n, $v])
                <div>
                    <div class="sub">{{ $n }}</div>
                    <div class="num sm">{{ D::num($v, 1) }}</div>
                    @include('partials.gauge', ['label' => $n, 'value' => $v, 'min' => 0, 'max' => 99.9, 'zone' => $weak !== null ? [(float) $weak, 99.9] : null, 'tick' => $weak !== null ? (float) $weak : null, 'state' => $sigState($v), 'scale' => ['0', '99.9']])
                </div>
            @endforeach
        </div>
    </div>

    <div class="card toned tone-violet">
        <div class="card-head">
            <div class="left"><span class="tile">@include('partials.icon', ['name' => 'cpu', 'size' => 21])</span>
            <div class="lbl">{{ __('Error code') }} @include('partials.help', ['text' => __('Self-check code reported by the converter. 0 means no error; any other number is listed in the converter manual.')])</div></div>
            @if ($err !== null)<span class="pill {{ (int) $err === 0 ? 'ok' : 'bad' }}">{{ (int) $err === 0 ? __('No error') : __('Error') }}</span>@endif
        </div>
        <div class="num mid">{{ $err ?? D::DASH }}</div>
        <p class="desc">24 {{ __('h') }}: {{ __(':a of :b readings had an error', ['a' => number_format((int) $s->errs), 'b' => number_format((int) $s->n)]) }}</p>
    </div>
</div>
<div class="gauge-legend" style="margin:-4px 0 18px"><span><i></i>{{ __('Normal range') }}</span><span><i class="t"></i> {{ __('Alert limit') }}</span></div>

<div class="card">
    <div class="card-head">
        <div class="left"><span class="tile sm tone-orange">@include('partials.icon', ['name' => 'bell', 'size' => 18])</span><div class="lbl" style="font-size:15px;color:var(--ink)">{{ __('Alert checks') }}</div></div>
        <a class="btn sec sm" href="{{ route('pengaturan', ['tab' => 'alerts']) }}">@include('partials.icon', ['name' => 'sliders', 'size' => 15]) {{ __('Change limits') }}</a>
    </div>
    <ul class="statuslist">
        @foreach ($rules as $r)
            <li>
                <span style="display:flex;flex-direction:column;font-weight:700">{{ Rules::name($r->code, $r->name) }}<small class="muted" style="font-size:12.5px;font-weight:500">{{ Rules::description($r->code) }}</small></span>
                @if (!$r->enabled)
                    <span class="pill info">{{ __('Off') }}</span>
                @elseif ($r->open_count > 0)
                    <a class="pill bad" href="{{ route('alert') }}" style="text-decoration:none">{{ __('Alert active') }}</a>
                @else
                    <span class="pill ok">OK</span>
                @endif
            </li>
        @endforeach
    </ul>
</div>
@endsection
