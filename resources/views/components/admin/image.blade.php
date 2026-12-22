@props(['name', 'label', 'path' => null, 'hint' => 'JPEG, PNG ou WebP, 8 Mo maximum. L’image est optimisée automatiquement (WebP, plusieurs tailles) et ses métadonnées sont supprimées.', 'removable' => true, 'required' => false])
@php $id = 'f-'.$name; @endphp
<div {{ $attributes->class('') }} data-preview-box>
    <span class="field-label">{{ $label }}@if($required) <span class="text-danger" aria-hidden="true">*</span>@endif</span>
    <div class="overflow-hidden rounded-field border border-line bg-sunken">
        <img id="{{ $id }}-preview" src="{{ \App\Support\Media::url($path, 'md') }}" alt="" class="aspect-[16/10] w-full object-cover" @unless($path) hidden @endunless>
        @unless ($path)<div class="grid aspect-[16/10] place-items-center text-subtle [--icon-size:2rem]" data-preview-empty><x-icon name="image" /></div>@endunless
    </div>
    <p class="mt-1 truncate text-xs text-subtle" data-media-label hidden></p>
    <div class="mt-2 flex gap-1.5">
        <label for="{{ $id }}" class="btn btn-secondary btn-sm flex-1 cursor-pointer"><x-icon name="upload" /> {{ $path ? 'Remplacer' : 'Téléverser' }}</label>
        @can('media.view')
            <button type="button" class="btn btn-secondary btn-sm flex-1" data-media-pick="image"><x-icon name="images" /> Médiathèque</button>
        @endcan
    </div>
    <input type="hidden" name="{{ $name }}_library" value="{{ old($name.'_library') }}" data-media-input>
    <input type="file" id="{{ $id }}" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" class="sr-only" data-preview="#{{ $id }}-preview" @error($name) aria-invalid="true" @enderror>
    @if ($path && $removable)
        <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_{{ $name }}" value="1" class="checkbox"> Retirer l’image actuelle</label>
    @endif
    <p class="field-hint">{{ $hint }}</p>
    @error($name)<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
</div>
