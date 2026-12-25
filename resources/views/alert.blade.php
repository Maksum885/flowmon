@extends('layouts.app', ['title' => __('Alerts')])
@use('App\Support\AlertRuleCatalog', 'Rules')
@use('App\Support\Display', 'D')
@section('content')
<div class="head">
    <div class="title"><h1>{{ __('Alerts') }}</h1></div>
    <div class="actions">
        <nav class="seg" aria-label="{{ __('Alerts') }}">
            <a @class(['on' => $tab === 'aktif']) href="{{ route('alert') }}" @if ($tab === 'aktif') aria-current="page" @endif>{{ __('Needs attention') }}</a>
            <a @class(['on' => $tab === 'riwayat']) href="{{ route('alert', ['tab' => 'riwayat']) }}" @if ($tab === 'riwayat') aria-current="page" @endif>{{ __('History') }}</a>
        </nav>
        @if ($unseen > 0)
            <form method="POST" action="{{ route('alert.seenall') }}">@csrf<button class="btn sec" type="submit">@include('partials.icon', ['name' => 'check', 'size' => 16]) {{ __('Mark all as seen') }}</button></form>
        @endif
    </div>
</div>
<div class="card">
    <div class="tbl-wrap">
    <table class="tbl">
        <thead><tr><th scope="col">{{ __('Alert') }}</th><th scope="col">{{ __('When') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col"><span class="sr-only">{{ __('Action') }}</span></th></tr></thead>
        <tbody>
        @forelse ($alerts as $a)
            @php [$sc, $sl] = D::alertStatus($a); @endphp
            <tr>
                <td style="white-space:normal;min-width:260px">
                    <b>{{ $a->rule ? Rules::name($a->rule->code, $a->rule->name) : __('Alert') }}</b>@if ($a->meter) <span class="pill info" style="margin-left:6px">{{ $a->meter->name }}</span>@endif
                    <div class="muted" style="font-size:13px;margin-top:2px">{{ D::alertDetail($a) }}</div>
                </td>
                <td style="white-space:normal;min-width:150px">{{ D::alertDuration($a) }}</td>
                <td><span class="pill {{ $sc }}">{{ $sl }}</span></td>
                <td class="r">
                    @if (!$a->seen_at)
                        <form method="POST" action="{{ route('alert.seen', $a) }}">@csrf<button class="btn sec sm" type="submit">{{ __('Mark as seen') }}</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="empty">{{ $tab === 'aktif' ? __('All clear') : __('No alerts yet.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    @if ($alerts->previousPageUrl() || $alerts->nextPageUrl())
        <div class="pager">
            @if ($alerts->previousPageUrl())<a class="btn sec sm" href="{{ $alerts->previousPageUrl() }}">← {{ __('Newer') }}</a>@endif
            <span class="muted">{{ __('Page') }} {{ $alerts->currentPage() }}</span>
            @if ($alerts->nextPageUrl())<a class="btn sec sm" href="{{ $alerts->nextPageUrl() }}">{{ __('Older') }} →</a>@endif
        </div>
    @endif
</div>
@endsection
