@props(['name', 'label', 'checked' => false, 'hint' => null, 'value' => '1'])
<div {{ $attributes->only('class') }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="flex items-start gap-3">
        <input type="checkbox" name="{{ $name }}" value="{{ $value }}" class="checkbox mt-0.5" @checked(old($name, $checked)) {{ $attributes->except('class') }}>
        <span><span class="font-bold text-strong">{{ $label }}</span>@if($hint)<span class="field-hint !mt-0 block">{{ $hint }}</span>@endif</span>
    </label>
</div>
