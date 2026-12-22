@php use App\Services\IdentityService as IS; @endphp
<x-layouts.admin title="Identité visuelle" subtitle="Qui vous êtes : nom, slogan, logos et ressources de marque. Les couleurs et polices se règlent dans Apparence." :breadcrumbs="['Site web' => route('admin.settings.hub', ['espace' => 'site'])]">
    <x-slot:actions>
        <a href="{{ route('admin.customization.edit') }}" class="btn btn-secondary btn-sm"><x-icon name="palette" /> Apparence (thème)</a>
    </x-slot:actions>
    <div class="grid grid-cols-1 gap-3 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <section class="card" aria-labelledby="logos-title">
            <div class="card-header"><h2 id="logos-title" class="card-title"><x-icon name="image" /> Logos et images de marque</h2></div>
            <ul class="divide-y divide-line">
                @foreach (IS::LOGO_SLOTS + IS::IMAGE_SLOTS as $slot => $label)
                    @php $url = $identity->logoUrl($slot); @endphp
                    <li class="flex flex-wrap items-center gap-2.5 px-3 py-2">
                        <span @class(['grid h-12 w-20 shrink-0 place-items-center overflow-hidden rounded-md border border-line', 'bg-inverse' => $slot === 'dark', 'bg-page' => $slot !== 'dark'])>
                            @if ($url)<img src="{{ $url }}" alt="" class="max-h-10 max-w-18 object-contain">@else<x-icon name="image-off" class="text-subtle" />@endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-strong">{{ $label }}</p>
                            <p class="text-xs text-subtle">{{ ['main' => 'En-tête, écran de démarrage (SVG animé), données structurées.', 'secondary' => 'Espaces réduits.', 'dark' => 'Pied de page et mode sombre.', 'favicon' => 'Onglet du navigateur et écran d’accueil des mobiles (32 et 180 px générés).', 'share' => 'Aperçu des liens partagés quand une page n’a pas d’image (1200 px conseillés).'][$slot] }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.site.identity.upload') }}" enctype="multipart/form-data" data-autosubmit-file>@csrf
                            <input type="hidden" name="slot" value="{{ $slot }}">
                            <label class="btn btn-secondary btn-sm cursor-pointer"><x-icon name="upload" /> {{ $url ? 'Remplacer' : 'Ajouter' }}
                                <input type="file" name="file" accept="{{ $slot === 'share' ? '.png,.jpg,.jpeg,.webp' : '.svg,.png,.jpg,.jpeg,.webp' }}" class="sr-only"></label>
                            <noscript><button class="btn btn-secondary btn-sm">Envoyer</button></noscript>
                        </form>
                        @if ($url)
                            <form method="POST" action="{{ route('admin.site.identity.remove', $slot) }}" data-confirm="Retirer « {{ $label }} » ? Le logo par défaut sera affiché." data-confirm-label="Retirer">@csrf @method('DELETE')
                                <button class="btn btn-ghost btn-icon btn-sm" title="Retirer"><x-icon name="x" /><span class="sr-only">Retirer {{ $label }}</span></button></form>
                        @endif
                    </li>
                @endforeach
            </ul>
            <p class="field-hint px-3 pb-2">SVG (assaini automatiquement), PNG, JPEG ou WebP, {{ round(config('security.uploads.logo_max_kb') / 1024, 1) }} Mo maximum. Appliqué immédiatement sur le site.</p>
            @error('file')<p class="field-error px-3 pb-2"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
        </section>

        <form method="POST" action="{{ route('admin.site.identity.update') }}" class="space-y-3" novalidate data-ajax-form>
            @csrf @method('PUT')
            <section class="card" aria-labelledby="org-title">
                <div class="card-header"><h2 id="org-title" class="card-title"><x-icon name="building-2" /> Organisation</h2></div>
                <div class="card-body space-y-3">
                    <x-admin.input name="site_full_name" label="Nom de l’organisation" :value="$settings['site_full_name']" required maxlength="120" hint="Pied de page, titre de la page d’accueil, données structurées. Le nom court du site se règle dans Général." />
                    <x-admin.input name="tagline" label="Slogan" :value="$settings['tagline']" maxlength="160" />
                </div>
            </section>
            <section class="card" aria-labelledby="res-title" data-resources>
                <div class="card-header"><h2 id="res-title" class="card-title"><x-icon name="folders" /> Ressources institutionnelles</h2>
                    @can('media.view')<button type="button" class="btn btn-secondary btn-sm" data-media-pick="resources" data-kind=""><x-icon name="plus" /> Ajouter depuis la médiathèque</button>@endcan</div>
                <div class="card-body" data-gallery-picks>
                    <p class="field-hint !mt-0 mb-2">Charte graphique, logos haute définition, kit presse… Fichiers de la médiathèque, proposés sur la page Contact.</p>
                    <input type="hidden" name="brand_resources" value="">
                    <ul class="space-y-1" data-gallery-list data-resource-list>
                        @foreach ($resources as $file)
                            <li class="flex items-center gap-2 rounded-md border border-line px-2 py-1 text-sm">
                                <x-icon :name="$file->isImage() ? 'image' : 'file-text'" /> <span class="min-w-0 flex-1 truncate">{{ $file->name }}</span>
                                <input type="hidden" name="brand_resources[]" value="{{ $file->id }}">
                                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-remove-row aria-label="Retirer {{ $file->name }}"><x-icon name="x" /></button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
            <x-admin.form-actions :cancel="route('admin.settings.hub', ['espace' => 'site'])" />
        </form>
    </div>
</x-layouts.admin>
