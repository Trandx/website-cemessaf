@php
    $n = fn ($k) => "items[{$item->id}][{$k}]";
    $o = fn ($k, $d = null) => old("items.{$item->id}.{$k}", $d);
    $type = $o('type', $item->type);
    $hasErrors = $errors->has("items.{$item->id}.*");
@endphp
<li id="menu-item-{{ $item->id }}" class="card" data-sortable-item data-label="{{ $item->label }}">
    <input type="hidden" name="{{ $n('id') }}" value="{{ $item->id }}">
    <input type="hidden" name="{{ $n('sort_order') }}" value="{{ $index + 1 }}" data-sortable-order>
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 px-2 py-1.5">
        <div class="flex min-w-0 shrink-0 grow basis-48 items-center gap-2">
            <button type="button" class="btn btn-ghost btn-icon btn-sm cursor-grab text-subtle" data-sortable-handle aria-label="Déplacer « {{ $item->label }} » (flèches haut et bas)"><x-icon name="grip-vertical" /></button>
            <span class="w-4 shrink-0 text-center text-xs font-bold tabular-nums text-subtle" data-sortable-position aria-hidden="true">{{ $index + 1 }}</span>
            <x-icon :name="$item->icon ?: ($depth ? 'corner-down-right' : 'menu')" class="shrink-0 text-subtle" />
            <p class="min-w-0 truncate text-sm font-semibold text-strong">{{ $item->label }} <span class="font-normal text-subtle">— {{ \App\Models\MenuItem::TYPES[$item->type] ?? $item->type }}</span></p>
        </div>
        <div class="ml-auto flex items-center gap-1">
            @unless ($item->is_visible)<span class="badge">Masqué</span>@endunless
            <label class="flex items-center gap-1.5 text-xs font-semibold"><input type="checkbox" class="checkbox" name="{{ $n('is_visible') }}" value="1" @checked($o('is_visible', $item->is_visible))> Visible</label>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-sortable-up title="Monter"><x-icon name="arrow-up" /><span class="sr-only">Monter</span></button>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-sortable-down title="Descendre"><x-icon name="arrow-down" /><span class="sr-only">Descendre</span></button>
        </div>
    </div>
    <details class="border-t border-line" @if($hasErrors || ! $item->is_visible && $item->label === 'Nouveau lien') open @endif>
        <summary class="cursor-pointer px-3 py-1.5 text-xs font-semibold text-subtle hover:text-strong">Réglages du lien</summary>
        <div class="grid grid-cols-1 gap-2.5 px-3 pb-3 sm:grid-cols-2 lg:grid-cols-4" data-menu-fields>
            <div>
                <label class="field-label" for="mi-{{ $item->id }}-label">Libellé</label>
                <input id="mi-{{ $item->id }}-label" name="{{ $n('label') }}" value="{{ $o('label', $item->label) }}" class="field" maxlength="80" required>
                @error("items.{$item->id}.label")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
            </div>
            <div>
                <label class="field-label" for="mi-{{ $item->id }}-type">Type de lien</label>
                <select id="mi-{{ $item->id }}-type" name="{{ $n('type') }}" class="field" data-menu-type>
                    @foreach (\App\Models\MenuItem::TYPES as $k => $l)
                        @continue($k === 'auto_pages' && ! $depth && $type !== 'auto_pages')
                        <option value="{{ $k }}" @selected($type === $k)>{{ $l }}</option>
                    @endforeach
                </select>
                @error("items.{$item->id}.type")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
            </div>
            <div data-menu-target="route" @if($type !== 'route') hidden @endif>
                <label class="field-label" for="mi-{{ $item->id }}-route">Page du site</label>
                <select id="mi-{{ $item->id }}-route" name="{{ $n('route') }}" class="field">
                    @foreach (config('navigation.routes') as $r => [$l]) <option value="{{ $r }}" @selected($o('route', $item->route) === $r)>{{ $l }}</option> @endforeach
                </select>
                @error("items.{$item->id}.route")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
            </div>
            <div data-menu-target="page" @if($type !== 'page') hidden @endif>
                <label class="field-label" for="mi-{{ $item->id }}-page">Page de contenu</label>
                <select id="mi-{{ $item->id }}-page" name="{{ $n('page_id') }}" class="field">
                    <option value="">Choisir…</option>
                    @foreach ($pages as $p) <option value="{{ $p->id }}" @selected((int) $o('page_id', $item->page_id) === $p->id)>{{ $p->title }}{{ $p->isPublished() ? '' : ' (non publiée)' }}</option> @endforeach
                </select>
                @error("items.{$item->id}.page_id")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
            </div>
            <div data-menu-target="url" @if($type !== 'url') hidden @endif>
                <label class="field-label" for="mi-{{ $item->id }}-url">Adresse</label>
                <input id="mi-{{ $item->id }}-url" name="{{ $n('url') }}" value="{{ $o('url', $item->url) }}" class="field" maxlength="255" placeholder="/rendez-vous ou https://…">
                @error("items.{$item->id}.url")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
            </div>
            <div>
                <label class="field-label" for="mi-{{ $item->id }}-parent">Emplacement</label>
                <select id="mi-{{ $item->id }}-parent" name="{{ $n('parent_id') }}" class="field">
                    <option value="">Premier niveau</option>
                    @foreach ($topLevel as $top)
                        @continue($top->id === $item->id)
                        <option value="{{ $top->id }}" @selected((int) $o('parent_id', $item->parent_id) === $top->id)>Dans « {{ $top->label }} »</option>
                    @endforeach
                </select>
                @error("items.{$item->id}.parent_id")<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
            </div>
            <div>
                <label class="field-label" for="mi-{{ $item->id }}-icon">Icône (sous-menu)</label>
                <input id="mi-{{ $item->id }}-icon" name="{{ $n('icon') }}" value="{{ $o('icon', $item->icon) }}" class="field" maxlength="40" placeholder="ex. newspaper">
            </div>
            <label class="flex items-center gap-2 self-end pb-2 text-sm"><input type="checkbox" class="checkbox" name="{{ $n('new_tab') }}" value="1" @checked($o('new_tab', $item->new_tab))> Ouvrir dans un nouvel onglet</label>
            <div class="flex items-end justify-end sm:col-span-2 lg:col-span-1">
                <button type="submit" form="delete-menu-{{ $item->id }}" class="btn btn-ghost btn-sm text-danger"><x-icon name="trash-2" /> Supprimer</button>
            </div>
        </div>
    </details>
    @if (! $depth)
        <ol class="space-y-1 px-2 pb-2 pl-8" data-sortable aria-label="Sous-menu de « {{ $item->label }} »">
            @foreach ($item->children as $child)
                @include('admin.site._menu-item', ['item' => $child, 'index' => $loop->index, 'depth' => 1, 'topLevel' => $topLevel, 'pages' => $pages])
            @endforeach
        </ol>
    @endif
</li>
