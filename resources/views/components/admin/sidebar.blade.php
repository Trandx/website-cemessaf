@props(['nav'])
{{--
    Barre latérale (structure : App\Support\AdminNavigation::sidebar()).
    Blocs repliables en accordéon (un seul ouvert : attribut name des <details>),
    couleur propre à chaque espace : tableau de bord (violet), Site web (vert), CMS (orange).
--}}
<nav class="wx-nav" aria-label="Navigation principale">
    @php $dash = $nav['dashboard']; @endphp
    <a href="{{ $dash['url'] }}" class="wx-nav-block wx-nav-block-link" data-tone="dashboard" @if($dash['active']) aria-current="page" @endif>
        <span class="wx-nav-tile"><x-icon :name="$dash['icon']" /></span>
        <span class="wx-nav-block-label">{{ $dash['label'] }}</span>
    </a>

    @foreach ($nav['blocks'] as $key => $block)
        <details class="wx-nav-block" name="wx-nav-space" data-tone="{{ $block['tone'] }}" @if($block['open']) open @endif>
            <summary class="wx-nav-summary">
                <span class="wx-nav-tile"><x-icon :name="$block['icon']" /></span>
                <span class="wx-nav-block-label">{{ $block['label'] }}</span>
                <span class="wx-nav-count" aria-label="{{ $block['count'] }} liens">{{ $block['count'] }}</span>
                <x-icon name="chevron-right" class="wx-nav-chevron" />
            </summary>
            <div class="wx-nav-body">
                <ul class="wx-nav-list">
                    <li><a href="{{ $block['overview']['url'] }}" class="wx-nav-item" @if($block['overview']['active']) aria-current="page" @endif><x-icon :name="$block['overview']['icon']" /><span>{{ $block['overview']['label'] }}</span></a></li>
                </ul>
                @foreach ($block['groups'] as $group => $items)
                    <div class="wx-nav-group" @if($group) role="group" aria-labelledby="nav-{{ $key }}-{{ $loop->index }}" @endif>
                        @if ($group)<p class="wx-nav-group-label" id="nav-{{ $key }}-{{ $loop->index }}">{{ $group }}</p>@endif
                        <ul class="wx-nav-list">
                            @foreach ($items as $item)
                                <li>
                                    <a href="{{ $item['url'] }}" class="wx-nav-item" @if($item['active']) aria-current="page" @endif>
                                        <x-icon :name="$item['icon']" /><span>{{ $item['label'] }}</span>
                                        @if (is_array($item['badge']))<span class="wx-nav-badge" data-level="{{ $item['badge'][0] }}">{{ $item['badge'][1] }}</span>
                                        @elseif ($item['badge'])<span class="wx-nav-badge">{{ $item['badge'] }}</span>@endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </details>
    @endforeach
</nav>
