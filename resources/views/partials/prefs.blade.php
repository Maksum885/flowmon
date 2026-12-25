{{-- Pilihan bahasa (EN/ID) dan tema (terang/gelap); dipakai di bilah atas dan halaman login. --}}
<nav class="langsw" aria-label="{{ __('Language') }}">
    @foreach (['en' => 'EN', 'id' => 'ID'] as $code => $txt)
        <a href="{{ route('lang', $code) }}" @class(['on' => app()->getLocale() === $code]) hreflang="{{ $code }}" lang="{{ $code }}" title="{{ $code === 'en' ? 'English' : 'Bahasa Indonesia' }}">{{ $txt }}</a>
    @endforeach
</nav>
<button type="button" class="rb theme-btn" data-theme-toggle aria-label="{{ __('Switch light / dark mode') }}" title="{{ __('Switch light / dark mode') }}">
    <span class="i-sun">@include('partials.icon', ['name' => 'sun', 'size' => 19])</span>
    <span class="i-moon">@include('partials.icon', ['name' => 'moon', 'size' => 19])</span>
</button>
