{{-- Diffusion de l'événement sur les réseaux sociaux (comptes configurés dans Paramètres › Réseaux sociaux) --}}
@php
    $existing = $post->exists ? $post->socialPublications->keyBy('social_integration_id') : collect();
    $selected = collect(old('social', $existing->reject(fn ($p) => $p->status === 'cancelled')->keys()->all()))->map(fn ($v) => (int) $v);
@endphp
@can('social.publish')
<div class="card" data-social @if($post->exists) data-preview-url="{{ route('admin.social.preview', $post) }}" @endif>
    <div class="card-header">
        <h2 class="card-title"><x-icon name="megaphone" /> Diffusion sur les réseaux sociaux</h2>
        @if ($existing->isNotEmpty())<a href="{{ route('admin.social.history', ['evenement' => $post->id]) }}" class="text-xs font-semibold">Historique</a>@endif
    </div>
    <div class="card-body space-y-2">
        @if ($integrations->isEmpty())
            <p class="text-sm text-subtle">Aucun compte connecté.
                @can('integrations.manage')<a href="{{ route('admin.integrations.create') }}">Connecter un réseau social</a>@endcan
            </p>
        @else
            <input type="hidden" name="social[]" value="">
            <p class="field-hint !mt-0">Choisissez les comptes : la diffusion part à la publication de l’événement (immédiatement s’il est déjà en ligne). Texte adapté automatiquement à chaque plateforme ; vous pouvez le personnaliser.</p>
            <ul class="divide-y divide-line rounded-md border border-line">
                @foreach ($integrations as $integration)
                    @php $pub = $existing->get($integration->id); $c = $integration->connector(); @endphp
                    <li class="px-2.5 py-2" data-social-row="{{ $integration->id }}">
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="flex min-w-0 flex-1 items-center gap-2">
                                <input type="checkbox" class="checkbox" name="social[]" value="{{ $integration->id }}" @checked($selected->contains($integration->id)) @disabled($pub && in_array($pub->status, ['published', 'processing'], true)) data-social-toggle>
                                <span class="pf ch-{{ $integration->platform }}"><x-icon :name="$c->icon()" /></span>
                                <span class="min-w-0"><span class="block truncate text-sm font-semibold text-strong">{{ $integration->name }}</span>
                                    <span class="block text-xs text-subtle">{{ $c->label() }} · {{ $c->isAutomatic() ? 'publication automatique' : 'partage assisté' }}@if($integration->status !== 'connected') · <span class="text-warning">{{ $integration->statusLabel() }}</span>@endif</span></span>
                            </label>
                            @if ($pub)
                                <span class="badge {{ $pub->statusBadge() }}"><x-icon :name="$pub->statusIcon()" /> {{ $pub->needsManualShare() ? 'À partager' : $pub->statusLabel() }}</span>
                                @if ($pub->external_url && $pub->status === 'published')<a href="{{ $pub->external_url }}" target="_blank" rel="noopener" class="btn btn-ghost btn-icon btn-sm" title="Voir la publication"><x-icon name="external-link" /></a>@endif
                                @if ($pub->needsManualShare())<a href="{{ $pub->external_url }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><x-icon name="share-2" /> Partager</a>@endif
                            @endif
                            <button type="button" class="btn btn-ghost btn-sm" data-social-customize aria-expanded="false" aria-controls="social-custom-{{ $integration->id }}"><x-icon name="pencil" /> Texte</button>
                        </div>
                        @if ($pub && $pub->status === 'failed')<p class="mt-1 flex items-start gap-1 text-xs text-danger"><x-icon name="circle-x" class="mt-px shrink-0 [--icon-size:0.8rem]" /> <span>{{ $pub->error }}</span></p>@endif
                        <div id="social-custom-{{ $integration->id }}" class="mt-2 space-y-1.5" hidden>
                            <label for="social-msg-{{ $integration->id }}" class="field-label">Texte personnalisé pour {{ $integration->name }} <span class="font-normal text-subtle">(facultatif, {{ number_format($c->maxLength(), 0, ',', ' ') }} caractères max.)</span></label>
                            <textarea id="social-msg-{{ $integration->id }}" name="social_message[{{ $integration->id }}]" rows="3" class="field" maxlength="5000" data-social-message>{{ old('social_message.'.$integration->id, $pub?->message) }}</textarea>
                            @if ($post->exists)
                                <div class="rounded-md bg-muted p-2">
                                    <div class="mb-1 flex items-center justify-between"><span class="text-xs font-semibold text-subtle">Aperçu du texte publié</span><span class="meta tabular-nums" data-social-count></span></div>
                                    <p class="whitespace-pre-line text-xs text-body" data-social-preview>Cliquez sur « Actualiser l’aperçu ».</p>
                                    <button type="button" class="btn btn-ghost btn-sm mt-1" data-social-refresh><x-icon name="refresh-cw" /> Actualiser l’aperçu</button>
                                </div>
                            @else
                                <p class="field-hint">L’aperçu du texte adapté sera disponible après le premier enregistrement.</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endcan
