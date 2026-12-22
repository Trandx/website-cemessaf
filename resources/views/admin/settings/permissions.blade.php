<x-layouts.admin title="Sécurité et permissions" subtitle="Droits accordés à chaque rôle. Le super administrateur dispose toujours de tous les droits." :breadcrumbs="['Paramètres' => route('admin.settings.hub')]">
    @if ($without2fa)
        <p class="alert alert-warning mb-3 text-sm"><x-icon name="shield-alert" /> {{ $without2fa }} administrateur(s) actif(s) sans double authentification. Elle est recommandée pour tous les comptes ayant accès aux intégrations et aux permissions.</p>
    @endif
    <form method="POST" action="{{ route('admin.permissions.update') }}">
        @csrf @method('PUT')
        <div class="card overflow-x-auto">
            <table class="table min-w-[40rem]">
                <thead><tr><th>Permission</th>@foreach ($roles as $role)<th class="w-28 text-center">{{ $role->label() }}</th>@endforeach</tr></thead>
                @foreach ($groups as $group => $permissions)
                    <tbody>
                        <tr><th colspan="{{ count($roles) + 1 }}" class="bg-muted text-xs">{{ $group }}</th></tr>
                        @foreach ($permissions as $key => $label)
                            <tr>
                                <td><span class="text-sm text-strong">{{ $label }}</span> <code class="meta">{{ $key }}</code></td>
                                @foreach ($roles as $role)
                                    <td class="text-center">
                                        <input type="checkbox" class="checkbox" name="matrix[{{ $role->value }}][]" value="{{ $key }}" @checked(in_array($key, $matrix[$role->value] ?? [], true)) aria-label="{{ $label }} — {{ $role->label() }}">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
        <div class="sticky bottom-0 z-10 -mx-3 mt-4 flex justify-end gap-2 border-t border-line bg-page/95 px-3 py-2 backdrop-blur sm:-mx-5 sm:px-5">
            <button type="submit" class="btn btn-primary"><x-icon name="check" /> Enregistrer</button>
        </div>
    </form>
    <form method="POST" action="{{ route('admin.permissions.update') }}" class="mt-2" data-confirm="Restaurer les permissions par défaut pour tous les rôles ?" data-confirm-label="Restaurer">
        @csrf @method('PUT') <input type="hidden" name="reset" value="1">
        <button class="btn btn-ghost btn-sm"><x-icon name="undo-2" /> Restaurer les permissions par défaut</button>
    </form>
</x-layouts.admin>
