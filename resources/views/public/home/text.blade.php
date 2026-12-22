{{-- Bloc de texte libre --}}
@php
    $style = $section->setting('style', 'plain');
    $classes = ['plain' => '', 'muted' => 'bg-muted', 'primary' => 'bg-primary-soft', 'inverse' => 'bg-inverse text-on-inverse'][$style] ?? '';
    $button = $section->setting('button_label') && $section->setting('button_url');
@endphp
<section class="section-tight border-t border-line {{ $classes }}" @if($section->displayTitle()) aria-labelledby="{{ $section->anchor() }}" @else aria-label="{{ \Illuminate\Support\Str::limit(strip_tags($section->body), 60) }}" @endif>
    <div class="container-site">
        <div class="measure">
            @if ($section->displayTitle())<h2 id="{{ $section->anchor() }}" @class(['text-white' => $style === 'inverse'])>{{ $section->displayTitle() }}</h2>@endif
            @if ($section->lead)<p @class(['lead mt-3', 'text-on-inverse-muted' => $style === 'inverse'])>{{ $section->lead }}</p>@endif
            @if (filled($section->body))
                <div @class(['prose-site mt-4', 'prose-inverse' => $style === 'inverse'])>{!! \App\Support\Markdown::toHtml($section->body) !!}</div>
            @endif
            @if ($button)
                <a href="{{ $section->setting('button_url') }}" class="btn {{ $style === 'inverse' ? 'btn-inverse' : 'btn-primary' }} mt-5" @if(str_starts_with($section->setting('button_url'), 'http')) target="_blank" rel="noopener" @endif>{{ $section->setting('button_label') }}</a>
            @endif
        </div>
    </div>
</section>
