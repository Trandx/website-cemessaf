@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'counter' => false, 'id' => null])
@php $id ??= 'f-'.str_replace(['[', ']', '.'], '-', $name); @endphp
@php $key = str_replace(['[', ']'], ['.', ''], $name); @endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="field-label">{{ $label }}@if($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($key, $value) }}" class="field" @if($required) required @endif
        @if($counter) data-count="{{ $id }}-count" @endif
        {{ $attributes->except('class') }}
        @error($key) aria-invalid="true" @enderror aria-describedby="{{ $id }}-hint {{ $id }}-error">
    <div class="flex justify-between gap-4">
        @if ($hint)<p class="field-hint" id="{{ $id }}-hint">{{ $hint }}</p>@else<span></span>@endif
        @if ($counter)<p class="field-hint tabular-nums" id="{{ $id }}-count" aria-live="polite"></p>@endif
    </div>
    @error($key)<p class="field-error" id="{{ $id }}-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
</div>
