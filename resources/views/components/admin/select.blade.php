@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => null, 'hint' => null, 'required' => false])
@php $id = 'f-'.trim(str_replace(['[', ']', '.'], '-', $name), '-'); $key = str_replace(['[', ']'], ['.', ''], $name); @endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="field-label">{{ $label }}@if($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <select id="{{ $id }}" name="{{ $name }}" class="field" @if($required) required @endif {{ $attributes->except('class') }} @error($key) aria-invalid="true" @enderror>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $k => $v)
            <option value="{{ $k }}" @selected((string) old($key, $value instanceof \BackedEnum ? $value->value : $value) === (string) $k)>{{ $v }}</option>
        @endforeach
    </select>
    @if ($hint)<p class="field-hint">{{ $hint }}</p>@endif
    @error($key)<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
</div>
