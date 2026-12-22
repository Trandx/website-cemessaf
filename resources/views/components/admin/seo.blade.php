@props(['model'])
<details class="card group" @if($errors->hasAny(['seo_title', 'seo_description', 'slug'])) open @endif>
    <summary class="card-body flex cursor-pointer list-none items-center justify-between font-bold text-strong">
        <span class="flex items-center gap-2"><x-icon name="search" class="text-primary" /> Référencement (SEO)</span>
        <x-icon name="chevron-down" class="transition group-open:rotate-180" />
    </summary>
    <div class="space-y-3 border-t border-line p-[var(--card-padding)]">
        <x-admin.input name="slug" label="Adresse de la page (slug)" :value="$model->slug" hint="Générée à partir du titre si vide. Lettres minuscules, chiffres et tirets." maxlength="180" />
        <x-admin.input name="seo_title" label="Titre pour les moteurs de recherche" :value="$model->seo_title" maxlength="70" :counter="true" hint="Par défaut : le titre. 60 caractères environ conseillés." />
        <x-admin.textarea name="seo_description" label="Description pour les moteurs de recherche" :value="$model->seo_description" maxlength="320" rows="3" :counter="true" hint="Par défaut : le chapô ou le résumé. 150 caractères environ conseillés." />
    </div>
</details>
