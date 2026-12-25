<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
@include('partials.headmeta')
<title>{{ __('Sign in') }} · Tunas Flowmon</title>
</head>
<body>
<div class="login-wrap">
    <section class="login-art" aria-hidden="true">
        <img src="{{ asset('images/brand/tunas-logo-light.png') }}" alt="" width="132" height="46">
        <div style="position:relative;z-index:1">
            <h2>{{ __('Flow meter monitoring') }}</h2>
            <p>{{ __('Live flow, daily water usage and meter health in one place.') }}</p>
            <div class="feats">
                <span>@include('partials.icon', ['name' => 'wave', 'size' => 16]) {{ __('Live flow') }}</span>
                <span>@include('partials.icon', ['name' => 'drop', 'size' => 16]) {{ __('Daily usage') }}</span>
                <span>@include('partials.icon', ['name' => 'bell', 'size' => 16]) {{ __('Alerts') }}</span>
            </div>
        </div>
        <div style="font-size:13px;color:#d3e0f5;position:relative;z-index:1">{{ config('app.location_name') }}</div>
    </section>
    <section class="login-form">
        <div class="prefs">@include('partials.prefs')</div>
        <div class="box">
            <img class="only-light" src="{{ asset('images/brand/tunas-logo.png') }}" alt="Tunas Industrial" width="144" height="50">
            <img class="only-dark" src="{{ asset('images/brand/tunas-logo-light.png') }}" alt="Tunas Industrial" width="144" height="50">
            <h1 style="font-size:26px;font-weight:800">{{ __('Sign in') }}</h1>
            <p class="muted" style="margin:4px 0 24px">{{ config('app.location_name') }}</p>
            <form method="POST" action="{{ url('/login') }}" style="display:flex;flex-direction:column;gap:16px" novalidate>
                @csrf
                @if ($errors->any())
                    <div class="err" role="alert" style="margin:0">{{ $errors->first() }}</div>
                @endif
                <div class="field">
                    <label for="u">{{ __('Username') }}</label>
                    <input id="u" name="username" type="text" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" required autofocus style="width:100%">
                </div>
                <div class="field">
                    <label for="p">{{ __('Password') }}</label>
                    <div class="pw-wrap">
                        <input id="p" name="password" type="password" autocomplete="current-password" required>
                        <button type="button" class="pw-toggle" aria-controls="p" aria-pressed="false" data-pw-toggle>{{ __('Show') }}</button>
                    </div>
                </div>
                <button class="btn" type="submit" style="height:46px;margin-top:4px">{{ __('Sign in') }}</button>
            </form>
        </div>
    </section>
</div>
<script>
(function () {
    var btn = document.querySelector('[data-pw-toggle]');
    var input = document.getElementById('p');
    var t = { show: @json(__('Show')), hide: @json(__('Hide')), showPw: @json(__('Show password')), hidePw: @json(__('Hide password')) };
    btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? t.hide : t.show;
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? t.hidePw : t.showPw);
    });
    btn.setAttribute('aria-label', t.showPw);
})();
</script>
<script src="{{ asset('js/flowmon.js') }}?v={{ filemtime(public_path('js/flowmon.js')) }}"></script>
</body>
</html>
