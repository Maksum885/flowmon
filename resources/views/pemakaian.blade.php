@extends('layouts.app', ['title' => __('Daily Usage')])
@use('App\Support\Display', 'D')
@php
    $fd = fn ($d) => D::dateTime($d);
    $enDate = fn (?string $ymd) => $ymd && preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)
        ? \Carbon\Carbon::createFromFormat('Y-m-d', $ymd)->locale(app()->getLocale())->translatedFormat('D, j M Y') : '';
@endphp
@section('content')
<div class="head">
    <div class="title">
        <div>
            <h1>{{ __('Daily Usage') }}{{ $meters->count() > 1 && $meter ? ' · ' . $meter->name : '' }}</h1>
            <div class="sub">{{ __('1 day = :t → :t next day', ['t' => $windowStart]) }}</div>
        </div>
    </div>
    <div class="actions">
    @include('partials.meterpicker')
    <nav class="seg" aria-label="{{ __('View') }}">
        <a @class(['on' => $tab === 'jendela']) href="{{ route('pemakaian', ['meter' => $meter?->id]) }}" @if ($tab === 'jendela') aria-current="page" @endif>{{ __('By day') }}</a>
        <a @class(['on' => $tab === 'rentang']) href="{{ route('pemakaian', ['tab' => 'rentang', 'meter' => $meter?->id]) }}" @if ($tab === 'rentang') aria-current="page" @endif>{{ __('Custom range') }}</a>
    </nav>
    </div>
</div>

@if ($tab === 'jendela')
    @if ($days)
        <section class="card" style="margin-bottom:16px">
            <div class="card-head"><div><h3 class="ctitle">{{ __('Water out per day') }}</h3><div class="sub">m³ · {{ __('click a day for its hourly detail') }}</div></div></div>
            @include('partials.barchart', ['bars' => $days, 'title' => __('Water out per day'), 'w' => 1100, 'h' => 240, 'every' => 1])
        </section>
    @endif
    @if ($hours !== null)
        <section class="card" id="hours" style="margin-bottom:16px;scroll-margin-top:84px">
            <div class="card-head">
                <div><h3 class="ctitle">{{ __('Water out per hour') }}</h3><div class="sub">{{ D::short($dayStart) }} – {{ D::short($dayStart->copy()->addDay()) }} · m³</div></div>
                <a class="btn sec sm" href="{{ route('pemakaian', ['meter' => $meter?->id]) }}">&times; {{ __('Close') }}</a>
            </div>
            @include('partials.barchart', ['bars' => $hours, 'title' => __('Water out per hour'), 'w' => 1100, 'h' => 240, 'every' => 1])
        </section>
    @endif
    <div class="card" style="margin-bottom:16px">
        <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th scope="col">{{ __('Start') }}</th><th scope="col">{{ __('End') }}</th><th scope="col" class="r">{{ __('Volume') }} (m³)</th><th scope="col">{{ __('Status') }}</th><th scope="col"><span class="sr-only">{{ __('Per hour') }}</span></th></tr></thead>
            <tbody>
            @forelse ($windows as $w)
                @php [$qc, $ql, $qt] = D::quality($w->quality); @endphp
                <tr>
                    <td>{{ $fd($w->window_start_at) }}</td>
                    <td>{{ $fd($w->window_end_at) }}</td>
                    <td class="num r">{{ D::volume($w->volume_m3, false) }}</td>
                    <td><span class="pill {{ $qc }}" @if ($qt) title="{{ $qt }}" @endif>{{ $ql }}</span>@if ($qt)<span class="sr-only"> – {{ $qt }}</span>@endif</td>
                    <td class="r"><a class="btn sec sm" href="{{ route('pemakaian', ['meter' => $meter?->id, 'day' => $w->window_start_at->timestamp, 'page' => request('page')]) }}#hours">{{ __('Per hour') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">{{ __('Appears after the first full day.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        @if ($windows->previousPageUrl() || $windows->nextPageUrl())
            <div class="pager">
                @if ($windows->previousPageUrl())<a class="btn sec sm" href="{{ $windows->previousPageUrl() }}">← {{ __('Newer') }}</a>@endif
                <span class="muted">{{ __('Page') }} {{ $windows->currentPage() }}</span>
                @if ($windows->nextPageUrl())<a class="btn sec sm" href="{{ $windows->nextPageUrl() }}">{{ __('Older') }} →</a>@endif
            </div>
        @endif
    </div>

    <form class="card" method="GET" action="{{ route('pemakaian.export') }}">
        <input type="hidden" name="meter" value="{{ $meter?->id }}">
        <div class="card-head"><div class="left"><span class="tile sm tone-orange">@include('partials.icon', ['name' => 'download', 'size' => 17])</span><div class="lbl" style="font-size:15px;color:var(--ink)">{{ __('Export to Excel (CSV)') }}</div></div></div>
        <div class="form-row">
            <div class="field">
                <label for="xf">{{ __('From') }}</label>
                <input id="xf" type="date" name="xf" value="{{ old('xf', $exportFrom) }}" placeholder="YYYY-MM-DD" required data-date-hint="xf-hint">
                <span class="hint" id="xf-hint">{{ $enDate(old('xf', $exportFrom)) }}</span>
            </div>
            <div class="field">
                <label for="xt">{{ __('To') }}</label>
                <input id="xt" type="date" name="xt" value="{{ old('xt', $exportTo) }}" placeholder="YYYY-MM-DD" required data-date-hint="xt-hint">
                <span class="hint" id="xt-hint">{{ $enDate(old('xt', $exportTo)) }}</span>
            </div>
            <div style="padding-bottom:24px"><button class="btn accent" type="submit">@include('partials.icon', ['name' => 'download', 'size' => 17]) {{ __('Download CSV') }}</button></div>
        </div>
        @if ($errors->has('xf') || $errors->has('xt'))
            <div class="err" role="alert">{{ $errors->first('xf') ?: $errors->first('xt') }}</div>
        @endif
    </form>
    <script>
    (function () {
        var fmt = new Intl.DateTimeFormat(@json(app()->getLocale() === 'id' ? 'id-ID' : 'en-GB'), { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
        document.querySelectorAll('[data-date-hint]').forEach(function (input) {
            var hint = document.getElementById(input.getAttribute('data-date-hint'));
            input.addEventListener('change', function () {
                var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(input.value);
                hint.textContent = m ? fmt.format(new Date(+m[1], m[2] - 1, +m[3])).replace(/^(\w+) /, '$1, ') : '';
            });
        });
    })();
    </script>
@else
    <form class="card" method="GET" action="{{ route('pemakaian') }}" style="margin-bottom:16px">
        <input type="hidden" name="tab" value="rentang">
        <input type="hidden" name="meter" value="{{ $meter?->id }}">
        <div class="form-row">
            <div class="field"><label for="from">{{ __('From') }}</label><input id="from" type="datetime-local" name="from" value="{{ $from }}" required></div>
            <div class="field"><label for="to">{{ __('To') }}</label><input id="to" type="datetime-local" name="to" value="{{ $to }}" required></div>
            <button class="btn" type="submit">{{ __('Calculate') }}</button>
        </div>
        <span class="hint">{{ __('Up to 31 days.') }}</span>
    </form>

    @if ($error)
        <div class="card"><div class="err" role="alert" style="margin:0">{{ $error }}</div></div>
    @elseif ($result)
        @php [$qc, $ql, $qt] = D::quality($result['quality'] ?? null); @endphp
        <div class="card hero">
            <div class="lbl">{{ __('Volume') }} {{ $fd($a) }} – {{ $fd($b) }}</div>
            <div class="num big">{{ D::volume($result['volume_m3'] ?? null, false) }} <small>m³</small></div>
            @if (!empty($result['quality']))
                <span class="pill {{ $qc }}" @if ($qt) title="{{ $qt }}" @endif>{{ $ql }}</span>
            @endif
        </div>
    @endif
@endif
@endsection
