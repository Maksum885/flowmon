@extends('layouts.app', ['title' => __('Data Log')])
@use('App\Support\Display', 'D')
@php $t = fn ($d) => $d ? D::local($d)->translatedFormat('j M Y H:i:s') : D::DASH; @endphp
@section('content')
<div class="head">
    <div class="title"><h1>{{ __('Data Log') }}</h1></div>
    <div class="actions">
    @if ($tab === 'pembacaan')@include('partials.meterpicker')@endif
    <nav class="seg" aria-label="{{ __('Log type') }}">
        <a @class(['on' => $tab === 'pembacaan']) href="{{ route('log', ['meter' => $meter?->id]) }}" @if ($tab === 'pembacaan') aria-current="page" @endif>{{ __('Readings') }}</a>
        <a @class(['on' => $tab === 'pesan']) href="{{ route('log', ['tab' => 'pesan']) }}" @if ($tab === 'pesan') aria-current="page" @endif>{{ __('Incoming messages') }}</a>
    </nav>
    </div>
</div>

<form class="card" method="GET" action="{{ route('log') }}" style="margin-bottom:16px">
    <input type="hidden" name="tab" value="{{ $tab }}">
    @if ($tab === 'pembacaan')<input type="hidden" name="meter" value="{{ $meter?->id }}">@endif
    <div class="form-row">
        <div class="field"><label for="tanggal">{{ __('Date') }}</label><input id="tanggal" type="date" name="tanggal" value="{{ $tanggal }}" placeholder="YYYY-MM-DD"></div>
        @if ($tab === 'pesan')
            <div class="field"><label for="status">{{ __('Status') }}</label>
                <select id="status" name="status">
                    <option value="">{{ __('All') }}</option>
                    @foreach (D::MESSAGE_STATUSES as $value => [, $label])<option value="{{ $value }}" @selected($status === $value)>{{ __($label) }}</option>@endforeach
                </select>
            </div>
        @endif
        <button class="btn" type="submit">{{ __('Apply') }}</button>
        @if ($tanggal || $status)<a class="btn sec" href="{{ route('log', $tab === 'pesan' ? ['tab' => 'pesan'] : ['meter' => $meter?->id]) }}">{{ __('Reset') }}</a>@endif
    </div>
</form>

<div class="card">
<div class="tbl-wrap">
@if ($tab === 'pembacaan')
    <table class="tbl">
        <thead><tr>
            <th scope="col">{{ __('Time') }}</th>
            <th scope="col" class="r">{{ __('Flow rate') }} (m³/h)</th>
            <th scope="col" class="r">{{ __('Velocity') }} (m/s)</th>
            <th scope="col" class="r">{{ __('Total forward') }} (m³)</th>
            <th scope="col" class="r">{{ __('Total reverse') }} (m³)</th>
            <th scope="col" class="r">{{ __('Signal quality') }}</th>
            <th scope="col" class="r">{{ __('Time ratio') }} (%)</th>
            <th scope="col" class="r">{{ __('Error code') }}</th>
        </tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr class="num">
                <td>{{ $t($r->measured_at) }}</td>
                <td class="r">{{ D::num($r->flow_rate, 2) }}</td>
                <td class="r">{{ D::num($r->velocity, 2) }}</td>
                <td class="r">{{ D::num($r->pos_total, 3) }}</td>
                <td class="r">{{ D::num($r->neg_total, 3) }}</td>
                <td class="r">{{ D::num($r->signal_quality, 0) }}</td>
                <td class="r">{{ D::num($r->time_ratio, 1) }}</td>
                <td class="r">{{ $r->error_code ?? D::DASH }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty">{{ $tanggal ? __('No readings on this date.') : __('No readings yet.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
@else
    <table class="tbl">
        <thead><tr><th scope="col">{{ __('Received') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Reason') }}</th><th scope="col">{{ __('Message') }}</th></tr></thead>
        <tbody>
        @forelse ($rows as $m)
            @php [$sc, $sl] = D::messageStatus($m->status); $payload = (string) $m->payload; @endphp
            <tr>
                <td class="num">{{ $t($m->received_at) }}</td>
                <td><span class="pill {{ $sc }}">{{ $sl }}</span></td>
                <td style="white-space:normal;min-width:200px">{{ D::messageReason($m->error) ?? D::DASH }}</td>
                <td style="max-width:420px">
                    <div class="muted" style="font-size:12px">{{ $m->topic }}</div>
                    <code title="{{ \Illuminate\Support\Str::limit($payload, 2000) }}" style="display:block;overflow:hidden;text-overflow:ellipsis;font-size:12px">{{ \Illuminate\Support\Str::limit($payload, 90) }}</code>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="empty">{{ __('No messages found.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
@endif
</div>
    @if ($rows->previousPageUrl() || $rows->nextPageUrl())
        <div class="pager">
            @if ($rows->previousPageUrl())<a class="btn sec sm" href="{{ $rows->previousPageUrl() }}">← {{ __('Newer') }}</a>@endif
            <span class="muted">{{ __('Page') }} {{ $rows->currentPage() }}</span>
            @if ($rows->nextPageUrl())<a class="btn sec sm" href="{{ $rows->nextPageUrl() }}">{{ __('Older') }} →</a>@endif
        </div>
    @endif
</div>
@endsection
