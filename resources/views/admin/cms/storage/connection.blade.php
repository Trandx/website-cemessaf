<x-layouts.admin :title="$connection->label" subtitle="Paramètres de connexion partagés par les espaces de stockage. Chaque espace est revérifié avant l’enregistrement." :breadcrumbs="['CMS' => route('admin.settings.hub', ['espace' => 'cms']), 'Stockage' => route('admin.cms.storage.index')]">
    <form method="POST" action="{{ route('admin.cms.storage.connection.update', $connection) }}" class="max-w-4xl space-y-3" novalidate>
        @csrf @method('PUT')
        @error('diagnostic')<p class="alert alert-danger text-sm" role="alert"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
        <section class="card">
            <div class="card-header"><h2 class="card-title"><x-icon name="plug" /> Connexion</h2>
                <span class="text-xs text-subtle">Utilisée par : {{ $connection->disks->pluck('label')->implode(', ') ?: 'aucun espace' }}</span></div>
            <div class="card-body">@include('admin.cms.storage._connection-fields', ['connection' => $connection])</div>
        </section>
        @include('admin.cms.storage._diagnostic', ['result' => session('diagnostic')])
        <x-admin.form-actions :cancel="route('admin.cms.storage.index')" label="Vérifier et enregistrer" />
    </form>
</x-layouts.admin>
