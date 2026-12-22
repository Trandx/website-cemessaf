<x-layouts.admin title="Paramètres du site" subtitle="Identité, mentions et liens utilisés sur l’ensemble du site.">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-3xl" novalidate>
        @csrf @method('PUT')
        <div class="card card-body grid gap-5 sm:grid-cols-2">
            <h2 class="text-h4 sm:col-span-2">Identité</h2>
            <x-admin.input name="site_name" label="Nom court" :value="$settings['site_name']" required maxlength="60" />
            <x-admin.input name="site_full_name" label="Nom complet" :value="$settings['site_full_name']" required maxlength="120" />
            <x-admin.input name="tagline" label="Slogan" :value="$settings['tagline']" maxlength="160" class="sm:col-span-2" />
            <x-admin.input name="appointment_note" label="Mention sur la prise de rendez-vous" :value="$settings['appointment_note']" maxlength="200" class="sm:col-span-2" hint="Affichée dans le bandeau supérieur, le menu mobile et la page Contact." />
        </div>
        <div class="card card-body mt-4 grid gap-5">
            <h2 class="text-h4">Réseaux et référencement</h2>
            <x-admin.input name="youtube_channel_url" type="url" label="Chaîne YouTube" :value="$settings['youtube_channel_url']" placeholder="https://www.youtube.com/@…" />
            <x-admin.input name="facebook_url" type="url" label="Page Facebook" :value="$settings['facebook_url']" placeholder="https://www.facebook.com/…" />
            <x-admin.textarea name="default_seo_description" label="Description par défaut (moteurs de recherche)" :value="$settings['default_seo_description']" rows="3" maxlength="320" :counter="true" />
        </div>
        <div class="alert alert-info mt-4 text-sm"><x-icon name="info" /><span>Les couleurs, polices et formes se règlent dans le fichier <code>resources/css/theme.css</code> (voir la documentation).</span></div>
        <x-admin.form-actions :cancel="route('admin.dashboard')" />
    </form>
</x-layouts.admin>
