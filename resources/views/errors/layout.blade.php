<x-layouts.public :seo="new \App\Support\Seo(title: $title, noindex: true)">
    <section class="section">
        <div class="container-site grid grid-cols-1 items-center gap-8 lg:grid-cols-[1fr_auto]">
            <div>
                <p class="text-lg font-bold text-primary">Erreur {{ $code }}</p>
                <h1 class="mt-3">{{ $title }}</h1>
                <p class="lead measure mt-5">{{ $message }}</p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('home') }}" class="btn btn-primary"><x-icon name="house" /> Revenir à l’accueil</a>
                    <a href="{{ route('contact') }}" class="btn btn-secondary">Contacter le CEMESSAF</a>
                </div>
            </div>
            <div class="acuity opacity-80" aria-hidden="true"><span class="l2">{{ $code }}</span><span class="l5">E  F  P  T  O  Z</span></div>
        </div>
    </section>
</x-layouts.public>
