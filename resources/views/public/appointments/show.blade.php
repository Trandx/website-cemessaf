<x-layouts.public :seo="$seo">
    <x-page-header :title="'Demande '.$appointment->reference" :lead="$appointment->visitorStatusText()" :breadcrumbs="['Rendez-vous' => route('appointments.create'), 'Suivi' => url()->current()]" />
    <section class="section-tight">
        <div class="container-site grid grid-cols-1 max-w-4xl gap-4 md:grid-cols-[1fr_16rem]">
            <div class="space-y-4">
                @if (session('success'))<div class="alert alert-success" role="status"><x-icon name="circle-check" /> {{ session('success') }} Conservez votre référence : <strong>{{ $appointment->reference }}</strong>.</div>@endif
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Votre demande</h2><span class="badge {{ $appointment->statusBadge() }}"><x-icon :name="$appointment->statusIcon()" /> {{ $appointment->statusLabel() }}</span></div>
                    <dl class="card-body grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt class="meta">Motif</dt><dd class="font-bold text-strong">{{ $appointment->reason }}</dd></div>
                        <div><dt class="meta">Centre ou service</dt><dd class="font-bold text-strong">{{ $appointment->profile?->name ?? '—' }}</dd></div>
                        <div><dt class="meta">{{ in_array($appointment->status, ['confirmed', 'rescheduled']) ? 'Date retenue' : 'Date souhaitée' }}</dt><dd class="font-bold text-strong">{{ $appointment->displayDate() }}</dd></div>
                        <div><dt class="meta">Déposée le</dt><dd>{{ $appointment->created_at->translatedFormat('j F Y à H\hi') }}</dd></div>
                    </dl>
                </div>
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Suivi</h2></div>
                    <ol class="card-body space-y-2 text-sm">
                        @foreach ($history as $h)
                            <li class="flex gap-2"><x-icon name="circle-check" class="mt-0.5 text-primary" /><span><span class="meta block">{{ $h->created_at->translatedFormat('j M Y, H\hi') }}</span>{{ $h->body }}</span></li>
                        @endforeach
                    </ol>
                </div>
            </div>
            <aside class="space-y-3">
                @if ($appointment->profile)
                    <div class="card card-body"><x-contact-profile :profile="$appointment->profile->load('activeChannels')" :message="'Bonjour, je vous contacte au sujet de ma demande '.$appointment->reference.'.'" /></div>
                @endif
            </aside>
        </div>
    </section>
</x-layouts.public>
