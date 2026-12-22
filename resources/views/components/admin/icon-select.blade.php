@props(['name' => 'icon', 'value' => null, 'label' => 'Icône'])
@php $icons = ['eye', 'smile', 'stethoscope', 'heart-pulse', 'calendar-check', 'building-2', 'target', 'history', 'flag', 'network', 'users', 'shield-check', 'file-text', 'badge-check', 'star', 'globe', 'map-pin', 'phone']; @endphp
<fieldset {{ $attributes->class('') }}>
    <legend class="field-label">{{ $label }}</legend>
    <div class="flex flex-wrap gap-2">
        @foreach ($icons as $icon)
            <label class="cursor-pointer">
                <input type="radio" name="{{ $name }}" value="{{ $icon }}" class="peer sr-only" @checked(old($name, $value) === $icon)>
                <span class="grid size-11 place-items-center rounded-md border border-line bg-card text-subtle peer-checked:border-primary peer-checked:bg-primary-soft peer-checked:text-primary peer-focus-visible:shadow-[var(--focus-ring)]" title="{{ $icon }}"><x-icon :name="$icon" /><span class="sr-only">{{ $icon }}</span></span>
            </label>
        @endforeach
    </div>
</fieldset>
