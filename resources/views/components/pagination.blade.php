@if ($paginator->hasPages())
    <nav aria-label="Pagination" class="mt-8 flex items-center justify-between gap-4">
        @if ($paginator->onFirstPage())
            <span class="btn btn-ghost btn-sm" aria-disabled="true"><x-icon name="chevron-left" /> Précédent</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-secondary btn-sm"><x-icon name="chevron-left" /> Précédent</a>
        @endif
        <ul class="hidden items-center gap-1 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="px-2 text-subtle">…</li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="grid size-10 place-items-center rounded-full bg-primary font-bold text-on-primary">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="grid size-10 place-items-center rounded-full font-bold text-strong no-underline hover:bg-sunken" aria-label="Page {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ul>
        <p class="meta sm:hidden">Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</p>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-secondary btn-sm">Suivant <x-icon name="chevron-right" /></a>
        @else
            <span class="btn btn-ghost btn-sm" aria-disabled="true">Suivant <x-icon name="chevron-right" /></span>
        @endif
    </nav>
@endif
