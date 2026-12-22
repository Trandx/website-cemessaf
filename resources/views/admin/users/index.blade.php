<x-layouts.admin title="Utilisateurs" subtitle="Comptes ayant accès à l’administration et leurs droits.">
    <x-slot:actions>@can('create', \App\Models\User::class)<a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm"><x-icon name="user-plus" /> Nouveau compte</a>@endcan</x-slot:actions>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Nom</th><th>Rôle</th><th>Double authentification</th><th>Dernière connexion</th><th>État</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td><div class="flex items-center gap-3"><span class="grid size-9 place-items-center rounded-full bg-primary-soft text-sm font-bold text-primary-strong">{{ $u->initials() }}</span><div><span class="font-bold text-strong">{{ $u->name }}</span>@if($u->is(auth()->user())) <span class="badge">Vous</span>@endif<span class="meta block">{{ $u->email }}</span></div></div></td>
                        <td>{{ $u->role->label() }}</td>
                        <td>@if($u->hasTwoFactorEnabled())<span class="badge badge-success"><x-icon name="shield-check" /> Activée</span>@else<span class="badge">Non activée</span>@endif</td>
                        <td class="text-subtle">{{ $u->last_login_at?->translatedFormat('j M Y, H\hi') ?? 'Jamais' }}</td>
                        <td>@if($u->is_active)<span class="badge badge-success">Actif</span>@else<span class="badge badge-danger">Désactivé</span>@endif</td>
                        <td><div class="flex justify-end gap-1">
                            @can('update', $u)<a href="{{ route('admin.users.edit', $u) }}" class="btn btn-ghost btn-icon btn-sm" title="Modifier"><x-icon name="pencil" class="[--icon-size:1rem]" /><span class="sr-only">Modifier</span></a>@endcan
                            @can('delete', $u)<x-admin.delete-form :action="route('admin.users.destroy', $u)" :label="'le compte de '.$u->name" />@endcan
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <section class="mt-5 card card-body" aria-labelledby="roles-title">
        <h2 id="roles-title" class="text-h4">Niveaux d’accès</h2>
        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach (\App\Enums\Role::cases() as $role)<div><dt class="font-bold text-strong">{{ $role->label() }}</dt><dd class="text-sm text-subtle">{{ $role->description() }}</dd></div>@endforeach
        </dl>
    </section>
</x-layouts.admin>
