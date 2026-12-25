{{-- Kolom formulir meter (dipakai untuk ubah dan tambah meter). --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px">
    <div class="field">
        <label for="{{ $id }}-code">{{ __('Code') }}</label>
        <input id="{{ $id }}-code" name="code" value="{{ $code }}" required maxlength="16" style="width:100%">
    </div>
    <div class="field">
        <label for="{{ $id }}-name">{{ __('Name') }}</label>
        <input id="{{ $id }}-name" name="name" value="{{ $name }}" required maxlength="100" style="width:100%">
    </div>
    <div class="field">
        <label for="{{ $id }}-topic">{{ __('MQTT topic (optional)') }}</label>
        <input id="{{ $id }}-topic" name="topic" value="{{ $topic }}" placeholder="{{ __('Any topic') }}" style="width:100%">
    </div>
    <div class="field">
        <label for="{{ $id }}-sort">{{ __('Display order') }}</label>
        <input id="{{ $id }}-sort" type="number" min="0" max="999" name="sort" value="{{ $sort }}" style="width:100%">
    </div>
</div>
<div class="field">
    <label for="{{ $id }}-mapping">{{ __('Mapping (JSON: field → R40A point)') }}</label>
    <textarea id="{{ $id }}-mapping" name="mapping" rows="13" style="font-family:'IBM Plex Mono',monospace;font-size:13px">{{ $mapping }}</textarea>
</div>
@if ($bag->any())
    <div class="err" role="alert">{{ $bag->first() }}</div>
@endif
