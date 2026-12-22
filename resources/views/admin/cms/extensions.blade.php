<x-layouts.admin title="Extensions et intégrations" subtitle="Activez les fonctionnalités optionnelles. Désactiver un module le retire du site public sans supprimer ses données." :breadcrumbs="['CMS' => route('admin.settings.hub', ['espace' => 'cms'])]">
    <form method="POST" action="{{ route('admin.cms.extensions.update') }}" novalidate data-ajax-form>
        @csrf @method('PUT')
        <section class="card" aria-labelledby="mod-title">
            <div class="card-header"><h2 id="mod-title" class="card-title"><x-icon name="puzzle" /> Modules</h2></div>
            <ul class="divide-y divide-line">
                @foreach ($modules as $m)
                    <li class="flex items-start gap-3 px-3 py-2.5">
                        <span class="grid size-8 shrink-0 place-items-center rounded-md bg-primary-soft text-primary"><x-icon :name="$m['icon']" /></span>
                        <div class="min-w-0 flex-1">
                            <label for="mod-{{ $m['key'] }}" class="text-sm font-semibold text-strong">{{ $m['label'] }}</label>
                            <p class="text-xs text-subtle">{{ $m['description'] }}</p>
                            <p class="mt-0.5 text-xs text-subtle"><span class="font-semibold">Désactivé :</span> {{ $m['off'] }}</p>
                        </div>
                        <input id="mod-{{ $m['key'] }}" type="checkbox" role="switch" class="switch mt-1" name="modules[]" value="{{ $m['key'] }}" @checked($m['enabled'])>
                    </li>
                @endforeach
            </ul>
        </section>
        <x-admin.form-actions :cancel="route('admin.settings.hub', ['espace' => 'cms'])" />
    </form>

    <section class="card mt-3" aria-labelledby="int-title">
        <div class="card-header"><h2 id="int-title" class="card-title"><x-icon name="plug" /> Services connectés</h2></div>
        <div class="card-body flex flex-wrap items-center gap-3 text-sm">
            <p class="flex-1">{{ $integrations }} intégration(s) configurée(s), dont {{ $activeIntegrations }} active(s). Les comptes de réseaux sociaux et leurs clés se gèrent dans <strong>Site web › Intégrations</strong>.</p>
            @can('integrations.manage')<a href="{{ route('admin.integrations.index') }}" class="btn btn-secondary btn-sm"><x-icon name="plug" /> Gérer les intégrations</a>@endcan
            @can('storage.manage')<a href="{{ route('admin.cms.storage.index') }}" class="btn btn-ghost btn-sm"><x-icon name="hard-drive" /> Stockage RustFS / S3</a>@endcan
        </div>
    </section>
</x-layouts.admin>
