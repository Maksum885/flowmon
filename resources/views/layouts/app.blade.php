<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
@include('partials.headmeta')
<title>{{ isset($title) ? $title . ' · ' : '' }}Tunas Flowmon</title>
</head>
<body>
@php
    $groups = [
        __('Monitoring') => [
            ['ringkasan', __('Overview'), 'grid'],
            ['pemakaian', __('Daily Usage'), 'drop'],
            ['grafik', __('Flow Charts'), 'chart'],
            ['kesehatan', __('Meter Health'), 'pulse'],
        ],
        __('Records') => [
            ['alert', __('Alerts'), 'bell'],
            ['log', __('Data Log'), 'list'],
        ],
        __('System') => [
            ['pengaturan', __('Settings'), 'sliders'],
        ],
    ];
    // Satu angka untuk badge sidebar dan lonceng: alert yang belum dilihat
    $unseenAlerts = \App\Models\Alert::whereNull('seen_at')->count();
    $username = auth()->user()->username;
    $initials = strtoupper(substr($username, 0, 2));
@endphp
<div class="shell">
<aside class="side" id="sidebar" aria-label="{{ __('Main navigation') }}">
    <a class="brand" href="{{ route('ringkasan') }}" aria-label="Tunas Industrial · {{ __('Overview') }}">
        <img class="logo-full" src="{{ asset('images/brand/tunas-logo-light.png') }}" alt="Tunas Industrial" width="138" height="48">
        <img class="logo-mark" src="{{ asset('images/brand/tunas-mark.png') }}" alt="Tunas Industrial" width="36" height="36">
    </a>
    <nav class="nav">
        @foreach ($groups as $group => $items)
            <div class="nav-label"><span>{{ $group }}</span></div>
            @foreach ($items as [$route, $label, $icon])
                <a href="{{ route($route) }}" @class(['on' => request()->routeIs($route)]) @if (request()->routeIs($route)) aria-current="page" @endif title="{{ $label }}">
                    <span class="ni">@include('partials.icon', ['name' => $icon, 'size' => 20])</span>
                    <span class="t">{{ $label }}</span>
                    @if ($route === 'alert' && $unseenAlerts > 0)
                        <span class="nbadge" data-alert-badge aria-label="{{ $unseenAlerts }} {{ __('unseen') }}">{{ $unseenAlerts > 99 ? '99+' : $unseenAlerts }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach
    </nav>
</aside>
<div class="scrim" data-nav-close></div>
<main class="main">
    <header class="top">
        <div class="top-left">
            <button type="button" class="rb menu-btn" aria-label="{{ __('Show / hide menu') }}" title="{{ __('Show / hide menu') }}" aria-controls="sidebar" aria-expanded="true" data-nav-toggle>@include('partials.icon', ['name' => 'menu', 'size' => 20])</button>
        </div>
        <div class="top-right">
            @if (!empty($live))
                <button type="button" class="live" data-live-toggle aria-pressed="true"
                        data-t-live="{{ __('Live') }}" data-t-off="{{ __('Paused') }}"
                        data-t-pause="{{ __('Updates every :n s. Click to pause.', ['n' => (int) $live]) }}"
                        data-t-resume="{{ __('Click to turn auto-refresh on') }}"><i aria-hidden="true"></i><span>{{ __('Live') }}</span></button>
            @endif
            @include('partials.prefs')
            <a class="rb" data-bell href="{{ route('alert') }}" aria-label="{{ __('Alerts') }}{{ $unseenAlerts ? ' (' . $unseenAlerts . ')' : '' }}" title="{{ __('Alerts') }}">
                @include('partials.icon', ['name' => 'bell', 'size' => 20])
                @if ($unseenAlerts > 0)<span class="count" aria-hidden="true">{{ $unseenAlerts > 99 ? '99+' : $unseenAlerts }}</span>@endif
            </a>
            <details class="usermenu">
                <summary aria-label="{{ __('Account menu') }}"><span class="av">{{ $initials }}</span></summary>
                <div class="menu">
                    <div class="who"><span class="av sm">{{ $initials }}</span><div><b>{{ $username }}</b><div class="muted" style="font-size:12.5px">Administrator</div></div></div>
                    <a href="{{ route('pengaturan', ['tab' => 'account']) }}">@include('partials.icon', ['name' => 'key', 'size' => 17]) {{ __('Change password') }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">@include('partials.icon', ['name' => 'logout', 'size' => 17]) {{ __('Log out') }}</button></form>
                </div>
            </details>
        </div>
    </header>
    <div class="content" @if (!empty($live)) data-live-root="{{ (int) $live }}" @endif>
        @yield('content')
    </div>
</main>
</div>

@if (session('status'))
    <div class="toast" role="status" data-toast>
        <span>{{ session('status') }}</span>
        <button type="button" aria-label="{{ __('Dismiss') }}" data-toast-close>&times;</button>
    </div>
@endif

<script src="{{ asset('js/flowmon.js') }}?v={{ filemtime(public_path('js/flowmon.js')) }}"></script>
</body>
</html>
