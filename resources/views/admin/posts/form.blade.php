@php $meta = \App\Models\Post::TYPES[$post->type]; $isEvent = $post->type === 'event'; @endphp
<x-layouts.admin :title="$post->exists ? $post->title : ($isEvent ? 'Nouvel événement' : 'Nouvelle actualité')" :breadcrumbs="[$meta['label'] => route('admin.posts.index', ['type' => $post->type])]">
    @if ($post->exists && $post->isPublished())
        <x-slot:actions><a href="{{ $post->publicUrl() }}" target="_blank" class="btn btn-secondary btn-sm"><x-icon name="eye" /> Voir sur le site</a></x-slot:actions>
    @endif
    <form method="POST" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" enctype="multipart/form-data" novalidate>
        @csrf @if($post->exists) @method('PUT') @endif
        <input type="hidden" name="type" value="{{ $post->type }}">
        <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_19rem]">
            <div class="space-y-3">
                <div class="card card-body space-y-3">
                    <x-admin.input name="title" label="Titre" :value="$post->title" required maxlength="180" />
                    <x-admin.textarea name="excerpt" :label="$isEvent ? 'Description courte' : 'Résumé'" :value="$post->excerpt" rows="2" maxlength="500" :counter="true" hint="Affiché dans les listes et utilisé pour les réseaux sociaux." />
                    <x-admin.markdown name="body" :label="$isEvent ? 'Description détaillée' : 'Contenu détaillé'" :value="$post->body" rows="10" />
                </div>
                @if ($isEvent)
                    <div class="card">
                        <div class="card-header"><h2 class="card-title">Date, lieu et participation</h2></div>
                        <div class="card-body grid gap-3 sm:grid-cols-2">
                            <x-admin.input name="event_starts_at" type="datetime-local" label="Début" :value="$post->event_starts_at?->format('Y-m-d\TH:i')" required />
                            <x-admin.input name="event_ends_at" type="datetime-local" label="Fin" :value="$post->event_ends_at?->format('Y-m-d\TH:i')" />
                            <x-admin.input name="event_location" label="Lieu" :value="$post->event_location" class="sm:col-span-2" maxlength="180" />
                            <x-admin.markdown name="event_participation" label="Modalités de participation" :value="$post->event_participation" rows="4" class="sm:col-span-2" maxlength="5000" hint="Entrée libre, inscription obligatoire, public concerné, documents à apporter… Mise en forme Markdown." />
                            <x-admin.input name="event_registration_url" type="url" label="Lien d’inscription (facultatif)" :value="$post->event_registration_url" class="sm:col-span-2" />
                        </div>
                    </div>
                    @include('admin.posts._social')
                @endif
                <x-admin.media :model="$post" />
                <x-admin.documents :model="$post" />
                <x-admin.seo :model="$post" />
            </div>
            <div class="space-y-3">
                <x-admin.publication :model="$post" />
                <div class="card card-body space-y-3">
                    <x-admin.select name="category_id" label="Catégorie" :options="$categories->pluck('name', 'id')" :value="$post->category_id" placeholder="Sans catégorie" />
                    <x-admin.select name="site_id" label="Implantation concernée" :options="$sites->pluck('name', 'id')" :value="$post->site_id" placeholder="Toutes" />
                    @if (auth()->user()->isAtLeast(\App\Enums\Role::Editor))
                        <x-admin.select name="author_id" label="Auteur" :options="$authors" :value="$post->author_id" />
                    @endif
                    <x-admin.checkbox name="is_featured" label="À la une" :checked="$post->is_featured" />
                </div>
                <x-admin.contact-profiles :model="$post" />
                <div class="card card-body space-y-3">
                    <x-admin.image name="cover" label="Image principale" :path="$post->cover_path" />
                    <x-admin.input name="cover_alt" label="Description de l’image" :value="$post->cover_alt" maxlength="180" />
                </div>
            </div>
        </div>
        <x-admin.form-actions :cancel="route('admin.posts.index', ['type' => $post->type])" :label="$post->exists ? 'Enregistrer' : 'Créer'" />
    </form>
</x-layouts.admin>
