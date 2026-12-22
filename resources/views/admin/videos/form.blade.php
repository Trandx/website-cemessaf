<x-layouts.admin :title="$video->exists ? 'Modifier la vidéo' : 'Ajouter une vidéo'" :breadcrumbs="['Vidéos' => route('admin.videos.index')]">
    <form method="POST" action="{{ $video->exists ? route('admin.videos.update', $video) : route('admin.videos.store') }}" enctype="multipart/form-data" novalidate>
        @csrf @if($video->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-4">
                <div class="card card-body space-y-3">
                    <x-admin.input name="youtube" label="URL ou identifiant YouTube" :value="$video->youtube_id ? 'https://www.youtube.com/watch?v='.$video->youtube_id : null" data-youtube-input placeholder="https://www.youtube.com/watch?v=…" hint="Formats acceptés : youtube.com/watch?v=…, youtu.be/…, youtube.com/shorts/… ou l’identifiant à 11 caractères." />
                    <p class="text-sm font-medium text-primary" data-youtube-id aria-live="polite"></p>
                    <img data-youtube-thumb alt="Miniature de la vidéo" class="aspect-video w-full max-w-sm rounded-md object-cover" hidden>
                    <x-admin.input name="title" label="Titre" :value="$video->title" required maxlength="180" />
                    <x-admin.markdown name="description" label="Description" :value="$video->description" rows="6" maxlength="5000" />
                </div>
                <div class="card card-body"><x-admin.input name="slug" label="Adresse de la page (slug)" :value="$video->slug" hint="Générée à partir du titre si vide." /></div>
            </div>
            <div class="space-y-4">
                <x-admin.publication :model="$video" />
                <div class="card card-body space-y-3">
                    <x-admin.select name="site_id" label="Implantation" :options="$sites->pluck('name', 'id')" :value="$video->site_id" placeholder="Les deux centres" />
                    <x-admin.input name="recorded_at" type="date" label="Date de la vidéo" :value="$video->recorded_at?->format('Y-m-d')" hint="Date de publication sur YouTube." />
                    <x-admin.checkbox name="is_featured" label="Mettre en avant" hint="Affichée en premier dans la médiathèque et sur l’accueil." :checked="$video->is_featured" />
                    <x-admin.input name="sort_order" type="number" label="Ordre" :value="$video->sort_order ?? 0" min="0" />
                </div>
                <div class="card card-body"><x-admin.image name="poster" label="Image d’aperçu (facultatif)" :path="$video->poster_path" hint="Remplace la miniature YouTube avant le lancement de la vidéo." /></div>
            </div>
        </div>
        <x-admin.form-actions :cancel="route('admin.videos.index')" />
    </form>
</x-layouts.admin>
