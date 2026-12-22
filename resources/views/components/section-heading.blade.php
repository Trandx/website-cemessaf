@props(['title', 'id' => null, 'lead' => null, 'link' => null, 'linkLabel' => null])
<div {{ $attributes->class('mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between') }}>
    <div>
        <h2 @if($id) id="{{ $id }}" @endif>{{ $title }}</h2>
        @if ($lead)<p class="lead measure mt-3 text-subtle">{{ $lead }}</p>@endif
    </div>
    @if ($link)
        <a href="{{ $link }}" class="btn btn-secondary btn-sm self-start md:self-auto">{{ $linkLabel }}</a>
    @endif
</div>
