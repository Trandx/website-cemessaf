@props(['name', 'label', 'value' => null, 'rows' => 14, 'hint' => 'Mise en forme Markdown : **gras**, *italique*, ## Intertitre, - liste, [lien](https://…). Le HTML n’est pas accepté.'])
@php $id = 'f-'.$name; @endphp
<div {{ $attributes->class('') }} data-markdown data-preview-url="{{ route('admin.markdown.preview') }}">
    <div class="mb-1.5 flex flex-wrap items-end justify-between gap-2">
        <label for="{{ $id }}" class="field-label !mb-0">{{ $label }}</label>
        <div role="tablist" class="flex rounded-pill bg-sunken p-1 text-sm">
            <button type="button" role="tab" aria-selected="true" class="rounded-pill px-3 py-1 font-bold aria-selected:bg-card aria-selected:shadow-sm" data-md-tab="write">Rédiger</button>
            <button type="button" role="tab" aria-selected="false" class="rounded-pill px-3 py-1 font-bold aria-selected:bg-card aria-selected:shadow-sm" data-md-tab="preview">Aperçu</button>
        </div>
    </div>
    <div class="overflow-hidden rounded-field border-[1.5px] border-line-strong focus-within:border-primary">
        <div class="flex flex-wrap gap-1 border-b border-line bg-muted px-2 py-1.5" role="toolbar" aria-label="Mise en forme">
            @foreach (['bold' => ['bold', 'Gras'], 'italic' => ['italic', 'Italique'], 'heading' => ['heading-2', 'Intertitre'], 'list' => ['list', 'Liste à puces'], 'ordered' => ['list-ordered', 'Liste numérotée'], 'quote' => ['quote', 'Citation'], 'link' => ['link', 'Lien']] as $action => [$icon, $title])
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-md-action="{{ $action }}" title="{{ $title }}"><x-icon :name="$icon" class="[--icon-size:1rem]" /><span class="sr-only">{{ $title }}</span></button>
            @endforeach
        </div>
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="field !rounded-none !border-0 font-mono text-sm !shadow-none" aria-describedby="{{ $id }}-hint" @error($name) aria-invalid="true" @enderror>{{ old($name, $value) }}</textarea>
        <div class="prose-site min-h-48 bg-card p-5" data-md-preview hidden></div>
    </div>
    <p class="field-hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @error($name)<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
</div>
