@props(['name', 'label', 'value' => null, 'hint' => null, 'rows' => 4, 'required' => false, 'counter' => false])
@php $id = 'f-'.$name; @endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="field-label">{{ $label }}@if($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="field" @if($required) required @endif @if($counter) data-count="{{ $id }}-count" @endif
        {{ $attributes->except('class') }} @error($name) aria-invalid="true" @enderror aria-describedby="{{ $id }}-hint {{ $id }}-error">{{ old($name, $value) }}</textarea>
    <div class="flex justify-between gap-4">
        @if ($hint)<p class="field-hint" id="{{ $id }}-hint">{{ $hint }}</p>@else<span></span>@endif
        @if ($counter)<p class="field-hint tabular-nums" id="{{ $id }}-count" aria-live="polite"></p>@endif
    </div>
    @error($name)<p class="field-error" id="{{ $id }}-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
</div>
