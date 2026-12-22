@props(['icon' => 'inbox', 'title', 'action' => null, 'actionLabel' => null])
<div {{ $attributes->class('rounded-card border border-dashed border-line-strong bg-muted px-6 py-9 text-center') }}>
    <span class="mx-auto grid size-14 place-items-center rounded-full bg-primary-soft text-primary [--icon-size:1.6rem]"><x-icon :name="$icon" /></span>
    <h2 class="mt-5 text-h4">{{ $title }}</h2>
    @if (trim($slot))<p class="measure mx-auto mt-2 text-subtle">{{ $slot }}</p>@endif
    @if ($action)<a href="{{ $action }}" class="btn btn-primary btn-sm mt-4">{{ $actionLabel }}</a>@endif
</div>
