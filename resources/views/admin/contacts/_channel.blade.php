<li class="rounded-md border border-line p-2.5" data-repeater-item>
    <input type="hidden" name="channels[{{ $i }}][id]" value="{{ $ch['id'] ?? '' }}">
    <input type="hidden" name="channels[{{ $i }}][remove]" value="0" data-repeater-remove-flag>
    <div class="grid grid-cols-1 gap-2 sm:grid-cols-[9rem_minmax(0,1fr)_minmax(0,1fr)_auto]">
        <div>
            <label class="field-label" for="ch-{{ $i }}-type">Type</label>
            <select id="ch-{{ $i }}-type" name="channels[{{ $i }}][type]" class="field">
                @foreach ($types as $k => $t)<option value="{{ $k }}" @selected(($ch['type'] ?? '') === $k)>{{ $t[0] }}</option>@endforeach
            </select>
        </div>
        <div><label class="field-label" for="ch-{{ $i }}-label">Libellé du bouton</label><input id="ch-{{ $i }}-label" name="channels[{{ $i }}][label]" value="{{ $ch['label'] ?? '' }}" class="field" maxlength="80"></div>
        <div><label class="field-label" for="ch-{{ $i }}-value">Numéro, identifiant ou adresse</label><input id="ch-{{ $i }}-value" name="channels[{{ $i }}][value]" value="{{ $ch['value'] ?? '' }}" class="field" maxlength="190" placeholder="Numéro principal"></div>
        <div class="flex items-end gap-1">
            <label class="flex h-[var(--input-height)] items-center gap-1.5 text-xs"><input type="checkbox" class="checkbox" name="channels[{{ $i }}][is_active]" value="1" @checked($ch['is_active'] ?? false)> Actif</label>
            <button type="button" class="btn btn-ghost btn-icon btn-sm text-danger" data-repeater-remove title="Retirer ce canal"><x-icon name="trash-2" /><span class="sr-only">Retirer ce canal</span></button>
        </div>
    </div>
    <details class="mt-1.5 text-xs" @if(!empty($ch['url']) || !empty($ch['prefilled_message'])) open @endif>
        <summary class="cursor-pointer text-subtle">Options avancées</summary>
        <div class="mt-1.5 grid gap-2 sm:grid-cols-2">
            <div><label class="field-label" for="ch-{{ $i }}-url">Lien personnalisé</label><input id="ch-{{ $i }}-url" name="channels[{{ $i }}][url]" value="{{ $ch['url'] ?? '' }}" class="field" maxlength="255" placeholder="https://…"></div>
            <div><label class="field-label" for="ch-{{ $i }}-msg">Message prérempli (WhatsApp, SMS)</label><input id="ch-{{ $i }}-msg" name="channels[{{ $i }}][prefilled_message]" value="{{ $ch['prefilled_message'] ?? '' }}" class="field" maxlength="500"></div>
        </div>
        <input type="hidden" name="channels[{{ $i }}][sort_order]" value="{{ $ch['sort_order'] ?? (is_numeric($i) ? $i : 99) }}">
    </details>
    @error('channels.'.$i.'.url')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
</li>
