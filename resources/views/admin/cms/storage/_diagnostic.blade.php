{{-- Résultat d'un diagnostic (rendu serveur après un refus, ou rempli par JavaScript après « Tester ») --}}
@php
    $cats = \App\Services\Storage\StorageDiagnostics::CATEGORIES;
    $icon = ['ok' => ['circle-check', 'text-success'], 'warn' => ['triangle-alert', 'text-warning'], 'fail' => ['circle-x', 'text-danger']];
@endphp
<div class="card" data-diagnostic @if(empty($result)) hidden @endif aria-live="polite">
    <div class="card-header"><h2 class="card-title"><x-icon name="list-checks" /> Diagnostic</h2><span class="text-xs text-subtle" data-diagnostic-summary>{{ $result['message'] ?? '' }}</span></div>
    <ul class="divide-y divide-line text-sm" data-diagnostic-steps>
        @foreach ($result['steps'] ?? [] as $step)
            <li class="flex gap-2 px-3 py-1.5" data-status="{{ $step['status'] }}">
                <x-icon :name="$icon[$step['status']][0]" class="mt-0.5 {{ $icon[$step['status']][1] }}" />
                <span class="min-w-0 flex-1"><span class="font-semibold text-strong">{{ $step['label'] }}</span> <span class="badge">{{ $cats[$step['category']] }}</span><span class="block text-xs text-subtle">{{ $step['message'] }}</span></span>
            </li>
        @endforeach
    </ul>
</div>
