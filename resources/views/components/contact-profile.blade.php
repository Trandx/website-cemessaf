@props(['profile', 'message' => null, 'compact' => false])
<section {{ $attributes->class('space-y-1.5') }} aria-label="{{ $profile->name }}">
    <div>
        <p class="text-sm font-bold text-strong">{{ $profile->name }}</p>
        @if ($profile->description && ! $compact)<p class="meta">{{ $profile->description }}</p>@endif
    </div>
    <ul class="grid gap-1.5">
        @foreach ($profile->activeChannels as $channel)
            @if ($href = $channel->href($message))
                <li>
                    <a href="{{ $href }}" class="channel-btn" @if($channel->opensExternally()) target="_blank" rel="noopener noreferrer" @endif data-channel="{{ $channel->type }}">
                        <span class="channel-icon {{ $channel->colorClass() }}"><x-icon :name="$channel->icon()" /></span>
                        <span class="min-w-0 flex-1"><span class="block">{{ $channel->displayLabel() }}</span>@if($channel->detail())<span class="meta block truncate">{{ $channel->detail() }}</span>@endif</span>
                        <x-icon :name="$channel->opensExternally() ? 'external-link' : 'chevron-right'" class="text-subtle" />
                    </a>
                </li>
            @endif
        @endforeach
    </ul>
</section>
