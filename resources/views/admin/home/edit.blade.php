@php
    use App\Support\HomeLayout;
    $old = old('sections');
    $rows = $old ? $sections->sortBy(fn ($s) => (int) ($old[$s->id]['sort_order'] ?? $s->sort_order))->values() : $sections;
    $val = fn ($s, $key, $default = null) => $old ? ($old[$s->id][$key] ?? null) : $default;
@endphp
<x-layouts.admin title="Page d’accueil" subtitle="Choisissez les sections affichées et leur ordre. Glissez-les, ou utilisez les flèches.">
    <x-slot:actions>
        <a href="{{ route('home') }}" target="_blank" class="btn btn-secondary btn-sm"><x-icon name="external-link" /> Voir la page d’accueil</a>
        <form method="POST" action="{{ route('admin.home.store') }}">@csrf<input type="hidden" name="type" value="text">
            <button class="btn btn-secondary btn-sm"><x-icon name="plus" /> Ajouter un bloc de texte</button></form>
    </x-slot:actions>

    @if ($errors->any())
        <p class="alert alert-danger mb-3 text-sm"><x-icon name="circle-alert" /> Certaines sections contiennent des erreurs : elles sont ouvertes ci-dessous.</p>
    @endif

    <form method="POST" action="{{ route('admin.home.update') }}" id="home-form" novalidate>
        @csrf @method('PUT')
        <p class="sr-only" aria-live="polite" data-sortable-status></p>
        <ol class="space-y-1.5" data-sortable aria-label="Sections de la page d’accueil, dans l’ordre d’affichage">
            @foreach ($rows as $s)
                @php
                    $visible = $old ? ! empty($old[$s->id]['is_visible']) : $s->is_visible;
                    $limits = HomeLayout::limits($s->type);
                    $hasErrors = $errors->has("sections.{$s->id}.*");
                    $isEmpty = in_array($s->type, $empty, true);
                    $name = fn ($k) => "sections[{$s->id}][{$k}]";
                    $fid = fn ($k) => "s{$s->id}-{$k}";
                @endphp
                <li id="section-{{ $s->id }}" class="card" data-sortable-item data-label="{{ $s->isRepeatable() ? ($s->title ?: $s->label()) : $s->label() }}">
                    <input type="hidden" name="{{ $name('id') }}" value="{{ $s->id }}">
                    <input type="hidden" name="{{ $name('sort_order') }}" value="{{ $loop->iteration }}" data-sortable-order>
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 px-2 py-1.5">
                        <div class="flex min-w-0 shrink-0 grow basis-48 items-center gap-2">
                            <button type="button" class="btn btn-ghost btn-icon btn-sm cursor-grab text-subtle active:cursor-grabbing" data-sortable-handle
                                aria-label="Déplacer « {{ $s->label() }} » (flèches haut et bas)" title="Glisser pour déplacer"><x-icon name="grip-vertical" /></button>
                            <span class="w-5 shrink-0 text-center text-xs font-bold tabular-nums text-subtle" data-sortable-position aria-hidden="true">{{ $loop->iteration }}</span>
                            <span class="grid size-8 shrink-0 place-items-center rounded-md {{ $visible ? 'bg-primary-soft text-primary' : 'bg-muted text-subtle' }}" data-visibility-icon><x-icon :name="$s->icon()" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-strong">{{ $s->label() }}@if($s->isRepeatable() && $s->title) <span class="font-normal text-subtle">— {{ $s->title }}</span>@endif</p>
                                <p class="hidden truncate text-xs text-subtle sm:block">{{ HomeLayout::TYPES[$s->type]['description'] ?? '' }}</p>
                            </div>
                        </div>
                        <div class="ml-auto flex items-center gap-1.5">
                            @if ($isEmpty)
                                <span class="badge badge-warning" title="La section reste cachée sur le site tant qu’aucun contenu n’est publié."><span class="hidden md:inline">Aucun contenu publié</span><span class="md:hidden">Sans contenu</span></span>
                            @endif
                            <label class="flex items-center gap-1.5 text-xs font-semibold">
                                <input type="checkbox" class="checkbox" name="{{ $name('is_visible') }}" value="1" @checked($visible) data-visibility-toggle>
                                Affichée
                            </label>
                            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-sortable-up title="Monter"><x-icon name="arrow-up" /><span class="sr-only">Monter « {{ $s->label() }} »</span></button>
                            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-sortable-down title="Descendre"><x-icon name="arrow-down" /><span class="sr-only">Descendre « {{ $s->label() }} »</span></button>
                        </div>
                    </div>

                        <details class="border-t border-line" @if($hasErrors || ($s->isRepeatable() && blank($s->body) && ! $s->is_visible)) open @endif>
                            <summary class="cursor-pointer px-3 py-1.5 text-xs font-semibold text-subtle hover:text-strong">Réglages</summary>
                            <div class="grid grid-cols-1 gap-3 px-3 pb-3 sm:grid-cols-2">
                                <div @class(['sm:col-span-2' => ! $limits])>
                                    <label for="{{ $fid('title') }}" class="field-label">Titre</label>
                                    <input id="{{ $fid('title') }}" name="{{ $name('title') }}" class="field" maxlength="160" value="{{ $val($s, 'title', $s->title) }}" placeholder="{{ HomeLayout::TYPES[$s->type]['title'] ?? '' }}">
                                    <p class="field-hint">{{ HomeLayout::TYPES[$s->type]['title'] ? 'Vide : « '.HomeLayout::TYPES[$s->type]['title'].' ».' : 'Facultatif.' }}@if($s->type === 'slides') Titre lu par les lecteurs d’écran.@endif</p>
                                    @error("sections.{$s->id}.title")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                                </div>
                                @if ($limits)
                                    <div>
                                        <label for="{{ $fid('limit') }}" class="field-label">Nombre d’éléments</label>
                                        <input id="{{ $fid('limit') }}" name="{{ $name('limit') }}" type="number" class="field" min="{{ $limits[1] }}" max="{{ $limits[2] }}" value="{{ $val($s, 'limit', $s->settings['limit'] ?? null) }}" placeholder="{{ $limits[0] }}">
                                        <p class="field-hint">De {{ $limits[1] }} à {{ $limits[2] }} ; vide : {{ $limits[0] }}.</p>
                                        @error("sections.{$s->id}.limit")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                                    </div>
                                @endif
                                @if (HomeLayout::TYPES[$s->type]['lead'] ?? false)
                                    <div class="sm:col-span-2">
                                        <label for="{{ $fid('lead') }}" class="field-label">Introduction</label>
                                        <textarea id="{{ $fid('lead') }}" name="{{ $name('lead') }}" rows="2" class="field" maxlength="500" placeholder="{{ HomeLayout::DEFAULT_LEADS[$s->type] ?? '' }}">{{ $val($s, 'lead', $s->lead) }}</textarea>
                                        @unless ($s->isRepeatable())<p class="field-hint">Vide : texte par défaut de la section.</p>@endunless
                                        @error("sections.{$s->id}.lead")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                                    </div>
                                @endif
                                @if ($s->type === 'text')
                                    <div class="sm:col-span-2">
                                        <label for="{{ $fid('body') }}" class="field-label">Texte</label>
                                        <textarea id="{{ $fid('body') }}" name="{{ $name('body') }}" rows="5" class="field font-mono text-xs" maxlength="10000">{{ $val($s, 'body', $s->body) }}</textarea>
                                        <p class="field-hint">Markdown : **gras**, *italique*, listes, [lien](https://…).</p>
                                        @error("sections.{$s->id}.body")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="{{ $fid('button_label') }}" class="field-label">Texte du bouton</label>
                                        <input id="{{ $fid('button_label') }}" name="{{ $name('button_label') }}" class="field" maxlength="60" value="{{ $val($s, 'button_label', $s->setting('button_label')) }}">
                                        @error("sections.{$s->id}.button_label")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="{{ $fid('button_url') }}" class="field-label">Lien du bouton</label>
                                        <input id="{{ $fid('button_url') }}" name="{{ $name('button_url') }}" class="field" maxlength="255" placeholder="/rendez-vous ou https://…" value="{{ $val($s, 'button_url', $s->setting('button_url')) }}">
                                        @error("sections.{$s->id}.button_url")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="{{ $fid('style') }}" class="field-label">Fond</label>
                                        <select id="{{ $fid('style') }}" name="{{ $name('style') }}" class="field">
                                            @foreach (HomeLayout::TEXT_STYLES as $k => $label)<option value="{{ $k }}" @selected($val($s, 'style', $s->setting('style', 'plain')) === $k)>{{ $label }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="flex items-end justify-end">
                                        <button type="submit" form="delete-section-{{ $s->id }}" class="btn btn-ghost btn-sm text-danger"><x-icon name="trash-2" /> Supprimer ce bloc</button>
                                    </div>
                                @endif
                            </div>
                        </details>
                </li>
            @endforeach
        </ol>
        <x-admin.form-actions :cancel="route('admin.home.edit')" label="Enregistrer la page d’accueil" />
    </form>

    @foreach ($sections->filter->isRepeatable() as $s)
        <form method="POST" action="{{ route('admin.home.destroy', $s) }}" id="delete-section-{{ $s->id }}" data-confirm="Supprimer le bloc « {{ $s->title ?: 'sans titre' }} » ? Les modifications non enregistrées seront perdues." data-confirm-label="Supprimer">@csrf @method('DELETE')</form>
    @endforeach
    <form method="POST" action="{{ route('admin.home.reset') }}" class="mt-2" data-confirm="Remettre les sections dans leur ordre d’origine, toutes affichées, avec leurs titres par défaut ? Les blocs de texte sont conservés mais masqués." data-confirm-label="Restaurer">@csrf
        <button class="btn btn-ghost btn-sm"><x-icon name="rotate-ccw" /> Composition par défaut</button>
    </form>
</x-layouts.admin>
