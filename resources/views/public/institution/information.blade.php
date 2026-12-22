<x-layouts.public :seo="$seo">
    <x-page-header :title="$page->title" :lead="$page->excerpt" :breadcrumbs="[$page->title => url()->current()]" />
    <div class="section">
        <article class="container-site">
            <div class="prose-site">{!! $page->html() !!}</div>
            <p class="meta mt-8">Mis à jour le {{ $page->updated_at->translatedFormat('j F Y') }}</p>
        </article>
    </div>
</x-layouts.public>
