<x-layouts.admin title="Médiathèque" subtitle="Tous les fichiers du site, sur le stockage {{ $config['mediaDisk'] }}. Organisez-les en dossiers et réutilisez-les dans les contenus." :breadcrumbs="['CMS' => route('admin.settings.hub', ['espace' => 'cms'])]">
    <div data-media-library data-config="{{ json_encode($config) }}" class="min-h-[70vh]">
        <p class="flex items-center gap-2 text-sm text-subtle"><x-icon name="loader-circle" class="animate-spin" /> Chargement de la médiathèque…</p>
        <noscript><p class="alert alert-warning">La médiathèque nécessite JavaScript.</p></noscript>
    </div>
</x-layouts.admin>
