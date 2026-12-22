@props(['model', 'edit', 'type' => null, 'deleteLabel' => 'cet élément', 'view' => null])
@php $status = $model->status instanceof \App\Enums\ContentStatus ? $model->status : null; @endphp
<div class="flex items-center justify-end gap-0.5">
    @if ($view && method_exists($model, 'isPublished') && $model->isPublished())
        <a href="{{ $view }}" target="_blank" class="btn btn-ghost btn-icon btn-sm" title="Voir sur le site"><x-icon name="eye" /><span class="sr-only">Voir sur le site</span></a>
    @endif
    @if ($type && $status)
        @can('publish', $model)
            @php
                $actions = match ($status) {
                    \App\Enums\ContentStatus::Published => ['unpublish' => ['Dépublier', 'circle-pause'], 'archive' => ['Archiver', 'archive']],
                    \App\Enums\ContentStatus::Scheduled => ['unpublish' => ['Annuler la programmation', 'calendar-x']],
                    \App\Enums\ContentStatus::Archived => ['restore' => ['Restaurer', 'archive-restore']],
                    default => ['publish' => ['Publier', 'send'], 'archive' => ['Archiver', 'archive']],
                };
            @endphp
            @foreach ($actions as $action => [$label, $icon])
                <form method="POST" action="{{ route('admin.publication.toggle', [$type, $model->id]) }}">@csrf @method('PATCH')
                    <input type="hidden" name="action" value="{{ $action }}">
                    <button class="btn btn-ghost btn-icon btn-sm" title="{{ $label }}"><x-icon :name="$icon" /><span class="sr-only">{{ $label }}</span></button>
                </form>
            @endforeach
        @endcan
    @endif
    @can('update', $model)
        <a href="{{ $edit }}" class="btn btn-ghost btn-icon btn-sm" title="Modifier"><x-icon name="square-pen" /><span class="sr-only">Modifier</span></a>
    @endcan
    @can('delete', $model)
        {{ $slot }}
    @endcan
</div>
