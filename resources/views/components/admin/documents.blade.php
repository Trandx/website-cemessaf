@props(['model'])
<div class="card card-body space-y-4">
    <h2 class="text-h4">Documents associés</h2>
    @if ($model->exists && $model->documents->isNotEmpty())
        <ul class="divide-y divide-line rounded-md border border-line">
            @foreach ($model->documents as $doc)
                <li class="flex items-center gap-3 p-3 text-sm">
                    <x-icon name="file-text" class="text-primary" />
                    <a href="{{ route('admin.documents.show', $doc) }}" class="flex-1 font-medium">{{ $doc->title }}</a>
                    <span class="meta">{{ $doc->extension() }}, {{ $doc->humanSize() }}</span>
                    <button form="delete-doc-{{ $doc->id }}" class="btn btn-ghost btn-icon btn-sm text-danger" title="Supprimer"><x-icon name="trash-2" class="[--icon-size:1rem]" /><span class="sr-only">Supprimer {{ $doc->title }}</span></button>
                </li>
            @endforeach
        </ul>
    @endif
    <div>
        <label for="f-documents" class="field-label">Ajouter des documents</label>
        <input id="f-documents" type="file" name="documents[]" multiple accept=".pdf,.docx,.xlsx,.odt" class="field py-2.5">
        <p class="field-hint">PDF, DOCX, XLSX ou ODT, 10 Mo maximum chacun. Le nom du fichier sert de titre ; il est modifiable ensuite.</p>
        @error('documents.*')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
    </div>
</div>
@if ($model->exists)
    @push('after-form')
        @foreach ($model->documents as $doc)
            <form id="delete-doc-{{ $doc->id }}" method="POST" action="{{ route('admin.documents.destroy', $doc) }}" data-confirm="Supprimer le document « {{ $doc->title }} » ?" data-confirm-label="Supprimer">@csrf @method('DELETE')</form>
        @endforeach
    @endpush
@endif
