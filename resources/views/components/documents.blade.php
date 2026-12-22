@props(['documents'])
@if ($documents->isNotEmpty())
    <section {{ $attributes->class('mt-8') }} aria-labelledby="docs-title">
        <h2 id="docs-title" class="text-h4">Documents à télécharger</h2>
        <ul class="mt-4 divide-y divide-line rounded-card border border-line">
            @foreach ($documents as $doc)
                <li>
                    <a href="{{ route('documents.download', $doc) }}" class="flex items-center gap-4 p-4 no-underline hover:bg-muted">
                        <span class="grid size-11 place-items-center rounded-md bg-primary-soft text-primary"><x-icon name="file-down" /></span>
                        <span class="flex-1"><span class="block font-bold text-strong">{{ $doc->title }}</span><span class="meta">{{ $doc->extension() }}, {{ $doc->humanSize() }}</span></span>
                        <x-icon name="download" class="text-subtle" />
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
