{{-- Pilihan meter; hanya tampil bila ada lebih dari satu meter. --}}
@if (isset($meter, $meters) && $meter && $meters->count() > 1)
    <nav class="seg" aria-label="{{ __('Meter') }}">
        @foreach ($meters as $m)
            <a @class(['on' => $m->id === $meter->id]) href="{{ request()->fullUrlWithQuery(['meter' => $m->id, 'page' => null]) }}" @if ($m->id === $meter->id) aria-current="page" @endif>{{ $m->label() }}</a>
        @endforeach
    </nav>
@endif
