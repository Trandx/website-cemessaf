@php
    $levelBadge = fn ($l) => match ($l) { 'emergency', 'alert', 'critical', 'error' => 'badge-danger', 'warning' => 'badge-warning', default => '' };
@endphp
<x-layouts.admin title="Système" subtitle="État technique de la plateforme, caches, tâches en arrière-plan et maintenance." :breadcrumbs="['CMS' => route('admin.settings.hub', ['espace' => 'cms'])]">
    <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
        <section class="card" aria-labelledby="ver-title">
            <div class="card-header"><h2 id="ver-title" class="card-title"><x-icon name="info" /> Versions et environnement</h2></div>
            <dl class="divide-y divide-line text-sm">
                @foreach ($versions as $label => $value)
                    <div class="flex gap-3 px-3 py-1.5"><dt class="w-52 shrink-0 text-subtle">{{ $label }}</dt><dd class="min-w-0 break-words font-medium text-strong">{{ $value }}</dd></div>
                @endforeach
                <div class="flex gap-3 px-3 py-1.5"><dt class="w-52 shrink-0 text-subtle">Espace disque libre</dt><dd class="font-medium text-strong">{{ $diskFree ? \Illuminate\Support\Number::fileSize($diskFree, 1) : '—' }}</dd></div>
                <div class="flex gap-3 px-3 py-1.5"><dt class="w-52 shrink-0 text-subtle">Mode débogage</dt>
                    <dd>@if ($debug)<span class="badge badge-danger">Activé : à désactiver en production (APP_DEBUG=false)</span>@else<span class="badge badge-success">Désactivé</span>@endif</dd></div>
                <div class="flex gap-3 px-3 py-1.5"><dt class="w-52 shrink-0 text-subtle">Planificateur</dt>
                    <dd>@if ($scheduler && $scheduler->gt(now()->subMinutes(5)))<span class="badge badge-success">Actif</span> <span class="text-xs text-subtle">dernier passage {{ $scheduler->diffForHumans() }}</span>
                        @else<span class="badge badge-warning">{{ $scheduler ? 'Arrêté depuis '.$scheduler->diffForHumans(null, true) : 'Jamais exécuté' }}</span> <span class="text-xs text-subtle">cron : <code>* * * * * php artisan schedule:run</code></span>@endif</dd></div>
            </dl>
        </section>

        <div class="space-y-3">
            <section class="card" aria-labelledby="mnt-title">
                <div class="card-header"><h2 id="mnt-title" class="card-title"><x-icon name="construction" /> Maintenance du site public</h2>
                    @if ($maintenance)<span class="badge badge-warning">En maintenance</span>@else<span class="badge badge-success">En ligne</span>@endif</div>
                <div class="card-body flex flex-wrap items-center gap-3">
                    <p class="min-w-0 flex-1 text-sm">Les visiteurs voient la page « Maintenance en cours ». L’administration reste accessible et, connecté, vous continuez à voir le site.</p>
                    <form method="POST" action="{{ route('admin.cms.system.maintenance') }}" @unless($maintenance) data-confirm="Mettre le site public en maintenance ? Les visiteurs ne pourront plus le consulter." data-confirm-label="Mettre en maintenance" @endunless>@csrf
                        <input type="hidden" name="enabled" value="{{ $maintenance ? 0 : 1 }}">
                        <button class="btn {{ $maintenance ? 'btn-primary' : 'btn-secondary' }} btn-sm"><x-icon :name="$maintenance ? 'circle-play' : 'circle-pause'" /> {{ $maintenance ? 'Remettre le site en ligne' : 'Mettre en maintenance' }}</button>
                    </form>
                </div>
            </section>
            <section class="card" aria-labelledby="cache-title">
                <div class="card-header"><h2 id="cache-title" class="card-title"><x-icon name="refresh-cw" /> Caches</h2></div>
                <div class="card-body flex flex-wrap items-center gap-3">
                    <p class="min-w-0 flex-1 text-sm">Paramètres, menus, thème, identité, disques, CSP et vues compilées. Utile après une intervention directe sur la base ou les fichiers.</p>
                    <form method="POST" action="{{ route('admin.cms.system.cache') }}">@csrf<button class="btn btn-secondary btn-sm"><x-icon name="eraser" /> Vider les caches</button></form>
                </div>
            </section>
            <section class="card" aria-labelledby="jobs-title">
                <div class="card-header"><h2 id="jobs-title" class="card-title"><x-icon name="list-checks" /> Tâches en arrière-plan</h2>
                    <span class="text-xs text-subtle">{{ $pendingJobs ?? '—' }} en attente · {{ $failedCount }} échouée(s)</span></div>
                @if ($failedCount)
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($failedJobs as $job)
                            <li class="px-3 py-1.5"><span class="font-medium text-strong">{{ \Illuminate\Support\Carbon::parse($job->failed_at)->isoFormat('D MMM HH:mm') }}</span> <span class="text-subtle">· file {{ $job->queue }}</span>
                                <p class="truncate text-xs text-subtle" title="{{ \Illuminate\Support\Str::before($job->exception, "\n") }}">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::before($job->exception, "\n"), 160) }}</p></li>
                        @endforeach
                    </ul>
                    <div class="flex gap-2 border-t border-line px-3 py-2">
                        <form method="POST" action="{{ route('admin.cms.system.retry') }}">@csrf<button class="btn btn-secondary btn-sm"><x-icon name="rotate-cw" /> Tout relancer</button></form>
                        <form method="POST" action="{{ route('admin.cms.system.flush') }}" data-confirm="Supprimer définitivement les {{ $failedCount }} tâche(s) échouée(s) ?" data-confirm-label="Supprimer">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-danger"><x-icon name="trash-2" /> Supprimer</button></form>
                    </div>
                @else
                    <p class="card-body text-sm text-subtle">Aucune tâche échouée. Les diffusions sociales et e-mails passent par la file : <code>php artisan queue:work</code> doit tourner en production.</p>
                @endif
            </section>
        </div>
    </div>

    <section class="card mt-3" aria-labelledby="log-title">
        <div class="card-header"><h2 id="log-title" class="card-title"><x-icon name="scroll-text" /> Journal technique (dernières entrées)</h2>
            <a href="{{ route('admin.audit.index') }}" class="btn btn-ghost btn-sm"><x-icon name="history" /> Journal d’activité</a></div>
        @if ($logs)
            <div class="table-wrap"><table class="table text-xs">
                <thead><tr><th scope="col" class="w-40">Date</th><th scope="col" class="w-24">Niveau</th><th scope="col">Message</th></tr></thead>
                <tbody>@foreach ($logs as $e)<tr><td class="whitespace-nowrap tabular-nums">{{ $e['time'] }}</td><td><span class="badge {{ $levelBadge($e['level']) }}">{{ $e['level'] }}</span></td><td class="break-all">{{ $e['message'] }}</td></tr>@endforeach</tbody>
            </table></div>
        @else
            <p class="card-body text-sm text-subtle">Aucune entrée récente.</p>
        @endif
    </section>
</x-layouts.admin>
