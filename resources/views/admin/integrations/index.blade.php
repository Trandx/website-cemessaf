<x-layouts.admin title="Réseaux sociaux et intégrations" subtitle="Comptes utilisés pour diffuser les événements. Les identifiants sont chiffrés et ne sont jamais réaffichés." :breadcrumbs="['Paramètres' => route('admin.settings.hub')]">
    <x-slot:actions>
        <a href="{{ route('admin.social.history') }}" class="btn btn-secondary btn-sm"><x-icon name="history" /> Historique des diffusions</a>
    </x-slot:actions>

    @if ($integrations->isNotEmpty())
        <div class="card mb-4 overflow-hidden">
            <table class="table table-stack">
                <thead><tr><th>Compte</th><th>Statut</th><th>Jeton</th><th>Diffusions</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($integrations as $integration)
                    @php $c = $connectors[$integration->platform] ?? null; @endphp
                    <tr>
                        <td data-label="Compte">
                            <a href="{{ route('admin.integrations.edit', $integration) }}" class="flex items-center gap-2 no-underline">
                                <span class="pf ch-{{ $integration->platform }}"><x-icon :name="$c?->icon() ?? 'plug'" /></span>
                                <span><span class="block font-semibold text-strong">{{ $integration->name }}</span><span class="block text-xs text-subtle">{{ $c?->label() }}@if($integration->account_name) · {{ $integration->account_name }}@endif</span></span>
                            </a>
                        </td>
                        <td data-label="Statut">
                            @if (! $integration->is_active)<span class="badge">Désactivée</span>
                            @else<span class="badge {{ $integration->statusBadge() }}">{{ $integration->statusLabel() }}</span>@endif
                            @if ($integration->last_error && $integration->status === 'error')<p class="mt-0.5 max-w-xs text-xs text-danger">{{ \Illuminate\Support\Str::limit($integration->last_error, 120) }}</p>@endif
                        </td>
                        <td data-label="Jeton" class="text-xs">
                            @if ($integration->token_expires_at)
                                <span class="{{ $integration->tokenExpiresSoon() ? 'font-semibold text-warning' : 'text-subtle' }}">{{ $integration->token_expires_at->isPast() ? 'Expiré le' : 'Expire le' }} {{ $integration->token_expires_at->format('d/m/Y') }}</span>
                            @else<span class="text-subtle">Sans expiration connue</span>@endif
                        </td>
                        <td data-label="Diffusions" class="text-xs"><span class="tabular-nums">{{ $integration->published_count }}</span> publiée(s)@if($integration->failed_count) · <span class="text-danger">{{ $integration->failed_count }} échec(s)</span>@endif</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <form method="POST" action="{{ route('admin.integrations.test', $integration) }}">@csrf<button class="btn btn-secondary btn-sm"><x-icon name="plug-zap" /> Tester</button></form>
                                <a href="{{ route('admin.integrations.edit', $integration) }}" class="btn btn-ghost btn-icon btn-sm" title="Modifier"><x-icon name="pencil" /><span class="sr-only">Modifier {{ $integration->name }}</span></a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 class="mb-2 text-base">Connecter un compte</h2>
    <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($connectors as $key => $c)
            <a href="{{ route('admin.integrations.create', ['plateforme' => $key]) }}" class="card card-body flex gap-2.5 no-underline transition-colors hover:border-primary">
                <span class="pf pf-lg ch-{{ $key }}"><x-icon :name="$c->icon()" /></span>
                <span class="min-w-0">
                    <span class="flex items-center gap-1.5 font-semibold text-strong">{{ $c->label() }} <span class="badge {{ $c->isAutomatic() ? 'badge-success' : '' }}">{{ $c->isAutomatic() ? 'API' : 'Partage assisté' }}</span></span>
                    <span class="mt-0.5 block text-xs text-subtle">{{ $c->capabilities() }}</span>
                </span>
            </a>
        @endforeach
    </div>
</x-layouts.admin>
