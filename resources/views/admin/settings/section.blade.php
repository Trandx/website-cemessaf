@php
    $spaceLabel = \App\Support\AdminNavigation::SPACES[$space]['label'];
    $value = fn ($key) => old($key, $values[$key] ?? null);
@endphp
<x-layouts.admin :title="$def['title']" :subtitle="$def['subtitle']" :breadcrumbs="[$spaceLabel => route('admin.settings.hub', ['espace' => $space])]">
    <form method="POST" action="{{ $action }}" class="max-w-3xl space-y-3" novalidate data-ajax-form>
        @csrf @method('PUT')
        @foreach ($def['groups'] as $group => $fields)
            <fieldset class="card">
                <legend class="sr-only">{{ $group }}</legend>
                <div class="card-header"><h2 class="card-title">{{ $group }}</h2></div>
                <div class="card-body grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($fields as $field)
                        @php [$key, $type, $label, $rules, $hint] = array_pad($field, 5, null); $options = $field[5] ?? []; $id = 'f-'.$key; $wide = in_array($type, ['textarea', 'origins', 'checkboxes', 'toggle', 'url'], true); @endphp
                        <div @class(['sm:col-span-2' => $wide])>
                            @if ($type === 'toggle')
                                <label class="flex items-start gap-2 text-sm">
                                    <input type="hidden" name="{{ $key }}" value="0">
                                    <input type="checkbox" id="{{ $id }}" name="{{ $key }}" value="1" class="checkbox mt-0.5" @checked(in_array((string) $value($key), ['1', 'true', 'on'], true))>
                                    <span><span class="font-semibold text-strong">{{ $label }}</span>@if($hint)<span class="field-hint !mt-0 block">{{ $hint }}</span>@endif</span>
                                </label>
                            @elseif ($type === 'checkboxes')
                                @php $checked = old($key, json_decode((string) ($values[$key] ?? '[]'), true) ?: []); @endphp
                                <span class="field-label">{{ $label }}</span>
                                <input type="hidden" name="{{ $key }}" value="">
                                <div class="flex flex-wrap gap-x-4 gap-y-1">
                                    @foreach ($options as $optValue => $optLabel)
                                        <label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="{{ $key }}[]" value="{{ $optValue }}" class="checkbox" @checked(in_array($optValue, (array) $checked, true))> {{ $optLabel }}</label>
                                    @endforeach
                                </div>
                                @if($hint)<p class="field-hint">{{ $hint }}</p>@endif
                            @else
                                <label for="{{ $id }}" class="field-label">{{ $label }}@if(in_array('required', $rules, true)) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
                                @if ($type === 'textarea' || $type === 'origins')
                                    <textarea id="{{ $id }}" name="{{ $key }}" rows="{{ $type === 'origins' ? 2 : 3 }}" @class(['field', 'font-mono text-xs' => $type === 'origins']) @if($type === 'origins') placeholder="https://…" spellcheck="false" @endif aria-describedby="{{ $id }}-hint">{{ $value($key) }}</textarea>
                                @elseif ($type === 'select')
                                    <select id="{{ $id }}" name="{{ $key }}" class="field" aria-describedby="{{ $id }}-hint">
                                        @foreach ($options as $optValue => $optLabel)<option value="{{ $optValue }}" @selected((string) $value($key) === (string) $optValue)>{{ $optLabel }}</option>@endforeach
                                    </select>
                                @else
                                    <input id="{{ $id }}" name="{{ $key }}" type="{{ $type }}" value="{{ $value($key) }}" class="field" aria-describedby="{{ $id }}-hint"
                                        @if($type === 'number') min="{{ $options['min'] ?? '' }}" max="{{ $options['max'] ?? '' }}" @endif @if(in_array('required', $rules, true)) required @endif>
                                @endif
                                @if($hint)<p class="field-hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
                            @endif
                            @error($key)<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        @if (! empty($def['shortcuts']))
            <div class="flex flex-wrap gap-1.5 text-xs">
                <span class="text-subtle">Voir aussi :</span>
                @foreach ($def['shortcuts'] as [$text, $route])
                    @if (Route::has($route))<a href="{{ route($route) }}" class="badge no-underline"><x-icon name="link-2" /> {{ $text }}</a>@endif
                @endforeach
            </div>
        @endif
        <x-admin.form-actions :cancel="route('admin.settings.hub', ['espace' => $space])" />
    </form>
</x-layouts.admin>
