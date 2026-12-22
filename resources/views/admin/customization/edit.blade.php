@php
    use App\Services\ThemeService as TS;
    $svc = app(TS::class);
    $colorGroups = [
        'Marque' => ['color_primary', 'color_secondary', 'color_accent'],
        'Textes' => ['color_heading', 'color_text'],
        'Fonds et bordures' => ['color_background', 'color_surface', 'color_border', 'color_footer'],
    ];
@endphp
<x-layouts.admin title="Personnalisation du site" subtitle="Logos, couleurs, typographie et apparence du site public. Modifiez, prévisualisez, puis publiez : aucun redéploiement nécessaire." :breadcrumbs="['Paramètres' => route('admin.settings.hub')]">
    <x-slot:actions>
        <a href="{{ route('admin.customization.preview') }}" target="_blank" class="btn btn-secondary btn-sm"><x-icon name="eye" /> Naviguer en aperçu</a>
        <form method="POST" action="{{ route('admin.customization.publish') }}" data-confirm="Publier ce thème ? Le site public l’utilisera immédiatement. La version actuelle sera conservée dans l’historique." data-confirm-label="Publier">@csrf
            <button class="btn btn-primary btn-sm" @disabled(! $hasChanges)><x-icon name="upload" /> Publier</button>
        </form>
    </x-slot:actions>

    <p class="alert {{ $hasChanges ? 'alert-warning' : 'alert-success' }} mb-3 text-sm">
        <x-icon :name="$hasChanges ? 'pencil-line' : 'circle-check'" />
        {{ $hasChanges ? 'Le brouillon contient des modifications non publiées.' : 'Le brouillon est identique au thème en ligne.' }}
        @if ($published)<span class="text-subtle">Thème en ligne publié le {{ $published->published_at?->translatedFormat('j F Y à H\hi') }}.</span>@endif
    </p>

    <div class="grid grid-cols-1 gap-3 xl:grid-cols-[24rem_minmax(0,1fr)]">
        <div class="space-y-3">
            {{-- Logos : formulaires indépendants (envoi de fichier) --}}
            <div class="card" id="logos">
                <div class="card-header"><h2 class="card-title"><x-icon name="image" /> Logos</h2></div>
                <ul class="divide-y divide-line">
                    @foreach (TS::LOGO_SLOTS as $slot => $label)
                        @php $url = $svc->logoUrl($draft, $slot); @endphp
                        <li class="flex items-center gap-2.5 px-3 py-2">
                            <span class="grid h-10 w-16 shrink-0 place-items-center rounded-md border border-line {{ $slot === 'dark' ? 'bg-inverse' : 'bg-page' }}">
                                @if ($url)<img src="{{ $url }}" alt="" class="max-h-8 max-w-14 object-contain">@else<x-icon name="image-off" class="text-subtle" />@endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-strong">{{ $label }}</p>
                                <form method="POST" action="{{ route('admin.customization.logo') }}" enctype="multipart/form-data" class="flex items-center gap-1" data-autosubmit-file>@csrf
                                    <input type="hidden" name="slot" value="{{ $slot }}">
                                    <label class="btn btn-ghost btn-sm -ml-1.5 cursor-pointer"><x-icon name="upload" /> {{ $url ? 'Remplacer' : 'Ajouter' }}
                                        <input type="file" name="logo" accept=".svg,.png,.jpg,.jpeg,.webp,image/svg+xml,image/png,image/jpeg,image/webp" class="sr-only"></label>
                                    <noscript><button class="btn btn-secondary btn-sm">Envoyer</button></noscript>
                                </form>
                            </div>
                            @if ($url)
                                <form method="POST" action="{{ route('admin.customization.logo.remove', $slot) }}">@csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-icon btn-sm" title="Retirer"><x-icon name="x" /><span class="sr-only">Retirer {{ $label }}</span></button></form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="field-hint px-3 pb-2">SVG (assaini automatiquement, animé dans l’écran de chargement) ou PNG, JPEG, WebP — {{ round(config('security.uploads.logo_max_kb') / 1024, 1) }} Mo max. Sans logo, le logo par défaut est affiché.</p>
                @error('logo')<p class="field-error px-3 pb-2"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
            </div>

            <form method="POST" action="{{ route('admin.customization.update') }}" class="space-y-3" id="theme-form" data-theme-form data-variables-url="{{ route('admin.customization.variables') }}" novalidate>
                @csrf @method('PUT')
                <div class="card">
                    <div class="card-header"><h2 class="card-title"><x-icon name="palette" /> Couleurs</h2></div>
                    <div class="card-body space-y-3">
                        @foreach ($colorGroups as $group => $keys)
                            <fieldset>
                                <legend class="mb-1 text-xs font-semibold text-subtle">{{ $group }}</legend>
                                <div class="space-y-1.5">
                                    @foreach ($keys as $key)
                                        <div class="flex items-center gap-2">
                                            <input type="color" id="c-{{ $key }}" value="{{ old($key, $tokens[$key]) }}" class="h-[var(--input-height)] w-10 shrink-0 cursor-pointer rounded-md border border-line bg-page p-0.5" data-color-picker="{{ $key }}" aria-label="{{ TS::COLORS[$key] }} (sélecteur)">
                                            <label for="t-{{ $key }}" class="min-w-0 flex-1 text-sm">{{ TS::COLORS[$key] }}</label>
                                            <input id="t-{{ $key }}" name="{{ $key }}" value="{{ old($key, $tokens[$key]) }}" class="field w-24 font-mono text-xs uppercase" maxlength="7" pattern="#[0-9a-fA-F]{6}" data-color-text="{{ $key }}" data-token>
                                        </div>
                                        @error($key)<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                        <div data-contrast-warnings aria-live="polite">
                            @foreach ($warnings as $w)<p class="alert alert-warning mt-1 text-xs"><x-icon name="triangle-alert" /> {{ $w }}</p>@endforeach
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h2 class="card-title"><x-icon name="type" /> Typographie</h2></div>
                    <div class="card-body grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                        <x-admin.select name="font_heading" label="Police des titres" :options="collect(TS::FONTS)->map(fn ($f) => $f['label'])" :value="$tokens['font_heading']" data-token />
                        <x-admin.select name="font_body" label="Police des textes" :options="collect(TS::FONTS)->map(fn ($f) => $f['label'])" :value="$tokens['font_body']" data-token />
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h2 class="card-title"><x-icon name="shapes" /> Composants</h2></div>
                    <div class="card-body grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                        <x-admin.select name="button_style" label="Boutons" :options="TS::BUTTON_STYLES" :value="$tokens['button_style']" data-token />
                        <x-admin.select name="card_style" label="Cartes" :options="TS::CARD_STYLES" :value="$tokens['card_style']" data-token />
                        <x-admin.select name="radius" label="Arrondis" :options="collect(TS::RADII)->map(fn ($r) => $r['label'])" :value="$tokens['radius']" data-token />
                        <x-admin.select name="density" label="Densité" :options="TS::DENSITIES" :value="$tokens['density']" data-token hint="Compacte : espacements réduits (recommandé)." />
                    </div>
                </div>

                <div class="sticky bottom-0 z-10 flex flex-wrap gap-1.5 rounded-lg border border-line bg-page/95 p-2 backdrop-blur">
                    <button class="btn btn-secondary btn-sm flex-1"><x-icon name="save" /> Enregistrer le brouillon</button>
                    <button class="btn btn-primary btn-sm flex-1" name="then" value="publish"><x-icon name="upload" /> Enregistrer et publier</button>
                </div>
            </form>

            <div class="card">
                <div class="card-header"><h2 class="card-title"><x-icon name="history" /> Versions</h2></div>
                <ul class="divide-y divide-line text-sm">
                    @forelse ($versions as $v)
                        <li class="flex items-center justify-between gap-2 px-3 py-1.5">
                            <span><span class="block">{{ $v->published_at?->translatedFormat('j M Y, H\hi') }}</span><span class="meta">{{ $v->author?->name ?? $v->label }}</span></span>
                            <form method="POST" action="{{ route('admin.customization.restore', $v) }}">@csrf<button class="btn btn-ghost btn-sm"><x-icon name="rotate-ccw" /> Restaurer</button></form>
                        </li>
                    @empty
                        <li class="px-3 py-3 text-xs text-subtle">Les versions publiées précédemment apparaîtront ici.</li>
                    @endforelse
                </ul>
                <form method="POST" action="{{ route('admin.customization.reset') }}" class="border-t border-line p-2" data-confirm="Charger les couleurs, polices et styles par défaut dans le brouillon ? Les logos sont conservés." data-confirm-label="Restaurer">@csrf
                    <button class="btn btn-ghost btn-sm w-full"><x-icon name="undo-2" /> Restaurer le thème par défaut</button>
                </form>
            </div>
        </div>

        {{-- Aperçu en direct --}}
        <section class="card sticky top-14 flex h-[calc(100vh-4.5rem)] min-h-[32rem] flex-col overflow-hidden" aria-labelledby="preview-title" data-preview-panel>
            <div class="card-header">
                <h2 id="preview-title" class="card-title"><x-icon name="monitor" /> Aperçu en direct</h2>
                <div class="tabs" role="group" aria-label="Largeur de l’aperçu">
                    <button type="button" class="tab" data-preview-width="100%" aria-pressed="true" title="Ordinateur"><x-icon name="monitor" /><span class="sr-only">Ordinateur</span></button>
                    <button type="button" class="tab" data-preview-width="820px" aria-pressed="false" title="Tablette"><x-icon name="tablet" /><span class="sr-only">Tablette</span></button>
                    <button type="button" class="tab" data-preview-width="390px" aria-pressed="false" title="Mobile"><x-icon name="smartphone" /><span class="sr-only">Mobile</span></button>
                </div>
            </div>
            <div class="flex flex-1 justify-center overflow-hidden bg-muted p-2">
                <iframe src="{{ route('admin.customization.preview', ['frame' => 1]) }}" title="Aperçu du site avec le brouillon" class="h-full w-full rounded-md border border-line bg-white shadow-sm transition-[max-width]" data-preview-frame></iframe>
            </div>
        </section>
    </div>
</x-layouts.admin>
