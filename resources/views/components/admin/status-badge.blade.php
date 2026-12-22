@props(['model'])
@php $status = $model->status instanceof \App\Enums\ContentStatus ? $model->status : \App\Enums\ContentStatus::tryFrom((string) $model->status); @endphp
@if ($status)
    <span class="badge {{ $status->badge() }}" @if($status === \App\Enums\ContentStatus::Scheduled && $model->published_at) title="Publication le {{ $model->published_at->translatedFormat('j M Y à H\hi') }}" @endif><x-icon :name="$status->icon()" /> {{ $status === \App\Enums\ContentStatus::Published ? 'En ligne' : $status->label() }}</span>
@endif
