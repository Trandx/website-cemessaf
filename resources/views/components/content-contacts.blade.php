@props(['model' => null, 'title' => 'Une question ?'])
{{-- Contacts propres au contenu, sinon profils par défaut (bouton de contact). --}}
@php
    $profiles = $model && method_exists($model, 'contactProfiles') ? $model->contactProfiles()->with('activeChannels')->get() : collect();
    if ($profiles->isEmpty()) {
        $profiles = $contactProfiles ?? collect();
    }
@endphp
<div {{ $attributes->class('card card-body space-y-3') }}>
    <p class="font-bold text-strong">{{ $title }}</p>
    @foreach ($profiles->take(3) as $profile)
        <x-contact-profile :profile="$profile" :compact="true" />
    @endforeach
    <div class="flex flex-wrap gap-1.5 border-t border-line pt-3">
        @module('appointments')<a href="{{ route('appointments.create') }}" class="btn btn-primary btn-sm"><x-icon name="calendar-check" /> Rendez-vous</a>@endmodule
        <a href="{{ route('contact') }}" class="btn btn-ghost btn-sm">Nous écrire</a>
    </div>
</div>
