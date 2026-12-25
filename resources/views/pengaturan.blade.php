@extends('layouts.app', ['title' => __('Settings')])
@use('App\Support\AlertRuleCatalog', 'Rules')
@section('content')
@php
    $tabs = [
        'general' => ['clock', __('General'), __('Day start time')],
        'meters' => ['gauge', __('Meters'), __('Flow meters & mapping')],
        'alerts' => ['bell', __('Alert rules'), __('When to raise an alert')],
        'account' => ['key', __('Account'), __('Change password')],
        'advanced' => ['cpu', __('Advanced'), __('For technicians')],
    ];
@endphp
<div class="head"><h1>{{ __('Settings') }}</h1></div>
<div class="settings">
<nav class="stabs" aria-label="{{ __('Settings sections') }}">
    @foreach ($tabs as $k => [$ic, $name, $hint])
        <a href="{{ route('pengaturan', ['tab' => $k]) }}" @class(['on' => $tab === $k]) @if ($tab === $k) aria-current="page" @endif>
            <span class="ni">@include('partials.icon', ['name' => $ic, 'size' => 19])</span>
            <span><b>{{ $name }}</b><small>{{ $hint }}</small></span>
        </a>
    @endforeach
</nav>
<div class="spane">
@if ($tab === 'general')

{{-- Umum --}}
<form class="card section" id="general" method="POST" action="{{ route('pengaturan.umum') }}">
    @csrf
    <div class="shead">
        <span class="tile tone-blue">@include('partials.icon', ['name' => 'clock', 'size' => 21])</span>
        <div><h2>{{ __('General') }}</h2><p class="section-sub">{{ __('Daily usage is counted from this time until the same time the next day.') }}</p></div>
    </div>
    <div class="form-row">
        <div class="field">
            <label for="window_start">{{ __('Day start time') }}</label>
            <input id="window_start" type="time" name="window_start" value="{{ old('window_start', $windowStart) }}" required aria-describedby="window_start_hint" style="min-width:180px">
            <span class="hint" id="window_start_hint">{{ __('24-hour, e.g. 09:00') }}</span>
        </div>
        <div style="padding-bottom:24px"><button class="btn" type="submit">{{ __('Save') }}</button></div>
    </div>
    @error('window_start')<div class="err" role="alert">{{ $message }}</div>@enderror
</form>

@elseif ($tab === 'meters')
<section class="card section" id="meters">
    <div class="shead">
        <span class="tile tone-teal">@include('partials.icon', ['name' => 'gauge', 'size' => 21])</span>
        <div><h2>{{ __('Meters') }}</h2><p class="section-sub">{{ __('Turn a meter off to stop reading it. Its history is kept.') }}</p></div>
    </div>
    @foreach ($meters as $m)
        @php $bag = $errors->getBag('meter' . $m->id); $mine = old('_meter') == (string) $m->id; @endphp
        <details class="mrow" @if ($bag->any()) open @endif>
            <summary>
                <span class="tile sm tone-blue">@include('partials.icon', ['name' => 'gauge', 'size' => 17])</span>
                <b>{{ $m->name }}</b>
                <span class="muted">{{ $m->code }}</span>
                <span class="pill {{ $m->enabled ? 'ok' : 'info' }}" style="margin-left:auto">{{ $m->enabled ? __('On') : __('Off') }}</span>
                <span class="chev">@include('partials.icon', ['name' => 'chevron', 'size' => 18])</span>
            </summary>
            <form method="POST" action="{{ route('pengaturan.meter.update', $m) }}" style="display:flex;flex-direction:column;gap:14px">
                @csrf
                <input type="hidden" name="_meter" value="{{ $m->id }}">
                @include('partials.meterfields', ['id' => 'm' . $m->id, 'bag' => $bag, 'code' => $mine ? old('code') : $m->code, 'name' => $mine ? old('name') : $m->name, 'topic' => $mine ? old('topic') : $m->topic, 'sort' => $mine ? old('sort') : $m->sort, 'mapping' => $mine ? old('mapping') : \App\Http\Controllers\PengaturanController::json($m->mapping)])
                <label class="switch">
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox" name="enabled" value="1" @checked($mine ? old('enabled') : $m->enabled)>
                    <span class="knob"></span>
                    <span>{{ __('Read this meter') }}</span>
                </label>
                <div><button class="btn" type="submit">{{ __('Save') }}</button></div>
            </form>
        </details>
    @endforeach

    @php $bag = $errors->getBag('meterNew'); $mine = old('_meter') === 'new'; @endphp
    <details class="mrow add" @if ($bag->any()) open @endif>
        <summary>
            <span class="tile sm tone-orange">@include('partials.icon', ['name' => 'plus', 'size' => 17])</span>
            <b>{{ __('Add meter') }}</b>
            <span class="chev" style="margin-left:auto">@include('partials.icon', ['name' => 'chevron', 'size' => 18])</span>
        </summary>
        <form method="POST" action="{{ route('pengaturan.meter.store') }}" style="display:flex;flex-direction:column;gap:14px">
            @csrf
            <input type="hidden" name="_meter" value="new">
            <p class="hint" style="margin:0">{{ __('Check the REG numbers against Data Log → Incoming messages.') }}</p>
            @include('partials.meterfields', ['id' => 'mnew', 'bag' => $bag, 'code' => $mine ? old('code') : $newMeter['code'], 'name' => $mine ? old('name') : $newMeter['name'], 'topic' => $mine ? old('topic') : '', 'sort' => $mine ? old('sort') : $newMeter['sort'], 'mapping' => $mine ? old('mapping') : $newMeter['mapping']])
            <div><button class="btn" type="submit">@include('partials.icon', ['name' => 'plus', 'size' => 16]) {{ __('Add meter') }}</button></div>
        </form>
    </details>
</section>

@elseif ($tab === 'alerts')
<form class="card section" id="alerts" method="POST" action="{{ route('pengaturan.alert') }}">
    @csrf
    <div class="shead">
        <span class="tile tone-orange">@include('partials.icon', ['name' => 'bell', 'size' => 21])</span>
        <div><h2>{{ __('Alert rules') }}</h2><p class="section-sub">{{ __('Choose which checks are on and when they alert you.') }}</p></div>
    </div>
    @foreach ($rules as $r)
        @php
            $fields = Rules::fields($r->code);
            $usesCount = Rules::usesCount($r->code);
            $desc = Rules::description($r->code);
        @endphp
        <div class="rule">
            <div>
                <div style="font-weight:700">{{ Rules::name($r->code, $r->name) }}</div>
                @if ($desc)<div class="muted" style="font-size:13px;margin-top:2px">{{ $desc }}</div>@endif
            </div>
            <div class="params">
                @foreach ($fields as [$k, $label, $unit])
                    <label>
                        <span class="l">{{ $label }}</span>
                        <span class="unit-input">
                            <input type="number" step="any" name="rules[{{ $r->id }}][p][{{ $k }}]" value="{{ $r->p[$k] ?? '' }}" @if ($r->code === 'weak_signal') placeholder="{{ __('Off') }}" @endif>
                            @if ($unit !== '')<span>{{ $unit }}</span>@endif
                        </span>
                    </label>
                @endforeach
                @if ($usesCount)
                    <label>
                        <span class="l">{{ __('After') }}</span>
                        <span class="unit-input">
                            <input type="number" min="1" max="100" name="rules[{{ $r->id }}][count]" value="{{ $r->consecutive_count }}">
                            <span>{{ __('readings in a row') }}</span>
                        </span>
                    </label>
                @else
                    <input type="hidden" name="rules[{{ $r->id }}][count]" value="{{ $r->consecutive_count }}">
                @endif
            </div>
            <label class="switch" title="{{ __('On') }} / {{ __('Off') }}">
                <input type="checkbox" name="rules[{{ $r->id }}][enabled]" value="1" @checked($r->enabled)>
                <span class="knob"></span>
                <span class="sr-only">{{ Rules::name($r->code, $r->name) }}</span>
            </label>
        </div>
    @endforeach
    <div style="margin-top:16px"><button class="btn" type="submit">{{ __('Save') }}</button></div>
</form>

@elseif ($tab === 'account')
<form class="card section" id="password" method="POST" action="{{ route('pengaturan.sandi') }}">
    @csrf
    <div class="shead">
        <span class="tile tone-violet">@include('partials.icon', ['name' => 'key', 'size' => 21])</span>
        <div><h2>{{ __('Change password') }}</h2><p class="section-sub">{{ __('Signed in as') }} <b>{{ auth()->user()->username }}</b></p></div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;max-width:900px">
        <div class="field">
            <label for="current_password">{{ __('Current password') }}</label>
            <input id="current_password" type="password" name="current_password" autocomplete="current-password" required style="width:100%">
            @error('current_password')<div class="err" role="alert">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="new_password">{{ __('New password') }}</label>
            <input id="new_password" type="password" name="password" autocomplete="new-password" required minlength="10" style="width:100%" aria-describedby="new_password_hint">
            <span class="hint" id="new_password_hint">{{ __('At least 10 characters.') }}</span>
            @error('password')<div class="err" role="alert">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">{{ __('Repeat new password') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required style="width:100%">
        </div>
    </div>
    <div style="margin-top:16px"><button class="btn" type="submit">{{ __('Save') }}</button></div>
</form>

@else
<section class="card section" id="advanced">
    <div class="shead">
        <span class="tile tone-navy">@include('partials.icon', ['name' => 'cpu', 'size' => 21])</span>
        <div><h2>{{ __('Advanced') }}</h2></div>
    </div>
    <div class="warnline">{{ __('Only change if instructed by your technician.') }}</div>
    <form method="POST" action="{{ route('pengaturan.umum') }}" style="display:flex;flex-direction:column;gap:16px">
        @csrf
        <input type="hidden" name="net_acc" value="0">
        <label class="switch">
            <input type="checkbox" name="net_acc" value="1" @checked($netAcc)>
            <span class="knob"></span>
            <span>{{ __('Cross-check volume with the meter\'s net total (Net Acc)') }}</span>
        </label>
        <div><button class="btn" type="submit">{{ __('Save') }}</button></div>
    </form>
</section>
@endif
</div>
</div>
@endsection
