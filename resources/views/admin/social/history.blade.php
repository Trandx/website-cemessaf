<x-layouts.admin title="Diffusions sociales" :subtitle="$event ? 'Événement : '.$event->title : 'Suivi des publications automatiques et des partages assistés, par plateforme.'">
    <x-slot:actions>
        @can('integrations.manage')<a href="{{ route('admin.integrations.index') }}" class="btn btn-secondary btn-sm"><x-icon name="plug" /> Comptes connectés</a>@endcan
    </x-slot:actions>
    <div class="mb-3 flex flex-wrap items-center gap-2">
        <nav class="tabs w-fit max-w-full" aria-label="Filtrer par statut">
            <a href="{{ route('admin.social.history', request()->except('statut', 'page')) }}" class="tab" @if(! $status) aria-current="page" @endif>Toutes <span class="meta">{{ $counts->sum() }}</span></a>
            @foreach (\App\Models\SocialPublication::STATUSES as $key => [$label])
                <a href="{{ route('admin.social.history', ['statut' => $key] + request()->except('statut', 'page')) }}" class="tab" @if($status === $key) aria-current="page" @endif>{{ $label }} <span class="meta">{{ $counts[$key] ?? 0 }}</span></a>
            @endforeach
        </nav>
        @if ($platforms->count() > 1)
            <form method="GET" class="ml-auto flex items-center gap-1.5">
                @if($status)<input type="hidden" name="statut" value="{{ $status }}">@endif
                <label for="pf" class="sr-only">Plateforme</label>
                <select id="pf" name="plateforme" class="field w-auto" data-autosubmit>
                    <option value="">Toutes les plateformes</option>
                    @foreach ($platforms as $p)<option value="{{ $p }}" @selected(request('plateforme') === $p)>{{ config("social.connectors.$p") ? app(\App\Services\Social\ConnectorRegistry::class)->for($p)->label() : $p }}</option>@endforeach
                </select>
                <noscript><button class="btn btn-secondary btn-sm">Filtrer</button></noscript>
            </form>
        @endif
    </div>

    <div class="card overflow-hidden">
        @if ($publications->isEmpty())
            <div class="px-4 py-10 text-center">
                <x-icon name="megaphone" class="block mx-auto text-subtle [--icon-size:1.5rem]" />
                <p class="mt-2 text-sm text-subtle">Aucune diffusion. Cochez des comptes dans un événement pour le diffuser sur vos réseaux.</p>
            </div>
        @else
            <table class="table table-stack">
                <thead><tr><th>Événement</th><th>Compte</th><th>Statut</th><th>Tentatives</th><th>Mise à jour</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($publications as $pub)
                    <tr>
                        <td data-label="Événement"><a href="{{ route('admin.posts.edit', $pub->post_id) }}" class="font-semibold">{{ \Illuminate\Support\Str::limit($pub->post?->title, 60) }}</a></td>
                        <td data-label="Compte"><span class="flex items-center gap-1.5"><span class="pf ch-{{ $pub->platform }}"><x-icon :name="$pub->integration?->connector()->icon() ?? 'share-2'" /></span>{{ $pub->integration_name }}</span></td>
                        <td data-label="Statut">
                            <span class="badge {{ $pub->statusBadge() }}"><x-icon :name="$pub->statusIcon()" /> {{ $pub->needsManualShare() ? 'À partager' : $pub->statusLabel() }}</span>
                            @if ($pub->error)<p class="mt-0.5 max-w-xs text-xs text-danger">{{ \Illuminate\Support\Str::limit($pub->error, 160) }}</p>@endif
                            @if ($pub->logs->isNotEmpty())
                                <details class="mt-0.5 text-xs"><summary class="cursor-pointer text-subtle">Journal ({{ $pub->logs->count() }})</summary>
                                    <ul class="mt-1 space-y-0.5">@foreach ($pub->logs->take(8) as $log)<li><span class="meta">{{ $log->created_at->format('d/m H:i') }}</span> {{ $log->message }}</li>@endforeach</ul>
                                </details>
                            @endif
                        </td>
                        <td data-label="Tentatives" class="tabular-nums">{{ $pub->attempts }}</td>
                        <td data-label="Mise à jour" class="text-xs text-subtle">{{ ($pub->published_at ?? $pub->updated_at)->format('d/m/Y H:i') }}</td>
                        <td>
                            <div class="flex flex-wrap justify-end gap-1">
                                @if ($pub->status === 'published' && $pub->external_url)<a href="{{ $pub->external_url }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><x-icon name="external-link" /> Voir</a>@endif
                                @if ($pub->needsManualShare())
                                    <a href="{{ $pub->external_url }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><x-icon name="share-2" /> Partager</a>
                                    <form method="POST" action="{{ route('admin.social.shared', $pub) }}">@csrf<button class="btn btn-primary btn-sm"><x-icon name="check" /> Marquer publiée</button></form>
                                @endif
                                @if ($pub->canRetry())<form method="POST" action="{{ route('admin.social.retry', $pub) }}">@csrf<button class="btn btn-secondary btn-sm"><x-icon name="rotate-ccw" /> Relancer</button></form>@endif
                                @if ($pub->canCancel())<form method="POST" action="{{ route('admin.social.cancel', $pub) }}" data-confirm="Annuler la diffusion sur {{ $pub->integration_name }} ?">@csrf<button class="btn btn-ghost btn-sm"><x-icon name="ban" /> Annuler</button></form>@endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="mt-3">{{ $publications->links() }}</div>
</x-layouts.admin>
