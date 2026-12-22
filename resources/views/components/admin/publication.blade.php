@props(['model'])
@php $canPublish = $model->exists ? Gate::allows('publish', $model) : Gate::allows('publish', get_class($model)); @endphp
<div class="card">
    <div class="card-header"><h2 class="card-title">Publication</h2>@if ($model->exists)<x-admin.status-badge :model="$model" />@endif</div>
    <div class="card-body space-y-3">
        @if ($canPublish)
            @php $current = $model->status === \App\Enums\ContentStatus::Scheduled ? 'published' : ($model->status?->value ?? 'draft'); @endphp
            <x-admin.select name="status" label="Statut" :options="\App\Enums\ContentStatus::options()" :value="$current" />
            <x-admin.input name="published_at" type="datetime-local" label="Date de publication" :value="$model->published_at?->format('Y-m-d\TH:i')" hint="Vide : publication immédiate. Date future : publication programmée (automatique)." />
        @else
            <input type="hidden" name="status" value="draft">
            <p class="alert alert-info"><x-icon name="info" /> Votre rôle permet d’enregistrer des brouillons. Un éditeur les publiera.</p>
        @endif
        @if ($model->exists)
            <p class="meta">Modifié le {{ $model->updated_at?->translatedFormat('j M Y à H\hi') }}</p>
        @endif
    </div>
</div>
