{{--
    Page d'accueil : sections choisies et ordonnées dans le CMS (Contenus › Page d'accueil).
    Chaque type de section a son gabarit dans resources/views/public/home/.
--}}
<x-layouts.public :seo="$seo">
    @unless ($hasHero)
        {{-- Sans bandeau d'accueil, la page garde un titre principal pour l'accessibilité et le référencement. --}}
        <h1 class="sr-only">{{ $settings['site_full_name'] ?? $settings['site_name'] }}</h1>
    @endunless

    @foreach ($sections as $item)
        @include('public.home.'.$item['section']->type, ['section' => $item['section']] + $item['data'])
    @endforeach
</x-layouts.public>
