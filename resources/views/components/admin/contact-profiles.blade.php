@props(['model'])
{{-- Profils de contact propres à ce contenu ; aucun coché = profils par défaut du bouton de contact. --}}
@php
    $all = \App\Models\ContactProfile::query()->where('is_active', true)->orderBy('sort_order')->get();
    $selected = collect(old('contact_profiles', $model->exists ? $model->contactProfiles()->pluck('contact_profiles.id')->all() : []))->map(fn ($v) => (int) $v);
@endphp
@if ($all->isNotEmpty())
    <fieldset class="card card-body space-y-1.5">
        <legend class="sr-only">Contacts affichés sur cette page</legend>
        <p class="text-sm font-semibold text-strong">Contacts affichés sur cette page</p>
        <input type="hidden" name="contact_profiles[]" value="">
        @foreach ($all as $profile)
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="contact_profiles[]" value="{{ $profile->id }}" @checked($selected->contains($profile->id))> {{ $profile->name }}</label>
        @endforeach
        <p class="field-hint">Aucun coché : les contacts par défaut sont proposés.</p>
    </fieldset>
@endif
