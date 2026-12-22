@props(['name', 'label', 'value' => null, 'rows' => 12, 'maxlength' => null, 'required' => false,
    'hint' => 'Markdown : **gras**, *italique*, ## titre, - liste, > citation, [lien](https://…), tableaux, blocs de code. Le HTML n’est pas accepté.'])
@php $id = 'f-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name); $errorKey = str_replace(['[', ']'], ['.', ''], $name); @endphp
{{-- Éditeur Markdown : le Markdown est la seule forme stockée ; l'aperçu est rendu par le serveur et assaini. --}}
<div {{ $attributes->class('') }} data-markdown data-preview-url="{{ route('admin.markdown.preview') }}" data-label="{{ $label }}">
    <div class="mb-1 flex items-end justify-between gap-2">
        <label for="{{ $id }}" class="field-label !mb-0">{{ $label }}@if($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
        <button type="button" class="btn btn-ghost btn-sm -mr-1 text-subtle" data-md-preview-open title="Voir le rendu final"><x-icon name="eye" /> Aperçu</button>
    </div>
    <div class="overflow-hidden rounded-field border border-[var(--field-border)] bg-[var(--field-bg)] focus-within:border-[var(--field-border-focus)]">
        <div class="flex flex-wrap items-center gap-0.5 border-b border-line bg-muted px-1 py-0.5" role="toolbar" aria-label="Mise en forme de « {{ $label }} »" aria-controls="{{ $id }}">
            @foreach ([
                'heading' => ['heading-2', 'Intertitre'], 'bold' => ['bold', 'Gras'], 'italic' => ['italic', 'Italique'], 'strike' => ['strikethrough', 'Barré'],
                '|1' => null,
                'list' => ['list', 'Liste à puces'], 'ordered' => ['list-ordered', 'Liste numérotée'], 'quote' => ['quote', 'Citation'],
                '|2' => null,
                'link' => ['link', 'Lien'], 'table' => ['table', 'Tableau'], 'code' => ['code', 'Bloc de code'],
            ] as $action => $def)
                @if ($def === null)
                    <span class="mx-0.5 h-4 w-px bg-line" aria-hidden="true"></span>
                @else
                    <button type="button" class="btn btn-ghost btn-icon btn-sm" data-md-action="{{ $action }}" title="{{ $def[1] }}"><x-icon :name="$def[0]" /><span class="sr-only">{{ $def[1] }}</span></button>
                @endif
            @endforeach
            @can('media.view')
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-media-pick="markdown" title="Image ou fichier de la médiathèque"><x-icon name="image-plus" /><span class="sr-only">Insérer une image de la médiathèque</span></button>
            @endcan
        </div>
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="field !rounded-none !border-0 font-mono !text-xs leading-relaxed !shadow-none" aria-describedby="{{ $id }}-hint"
            @if($maxlength) maxlength="{{ $maxlength }}" @endif @if($required) required @endif @error($errorKey) aria-invalid="true" @enderror>{{ old($errorKey, $value) }}</textarea>
    </div>
    <p class="field-hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @error($errorKey)<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
</div>
