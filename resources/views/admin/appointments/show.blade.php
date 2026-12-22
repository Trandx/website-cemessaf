@php
    $a = $appointment;
    $actions = [
        'confirmed' => ['Confirmer', 'circle-check', 'btn-primary'],
        'rescheduled' => ['Proposer une autre date', 'calendar-clock', 'btn-secondary'],
        'refused' => ['Refuser', 'circle-x', 'btn-ghost text-danger'],
        'completed' => ['Marquer comme effectué', 'check-check', 'btn-primary'],
        'cancelled' => ['Annuler le rendez-vous', 'ban', 'btn-ghost'],
        'pending' => ['Remettre en attente', 'hourglass', 'btn-secondary'],
    ];
    $visitorEmails = \App\Support\AppointmentSettings::visitorEmails();
@endphp
<x-layouts.admin :title="'Rendez-vous '.$a->reference" :subtitle="'Reçu le '.$a->created_at->translatedFormat('j F Y à H\hi')" :breadcrumbs="['Rendez-vous' => route('admin.appointments.index')]">
    <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_21rem]">
        <div class="space-y-3">
            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ $a->name }}</h2><span class="badge {{ $a->statusBadge() }}"><x-icon :name="$a->statusIcon()" /> {{ $a->statusLabel() }}</span></div>
                <dl class="card-body grid gap-x-4 gap-y-2 text-sm sm:grid-cols-2">
                    <div><dt class="meta">Téléphone</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $a->phone) }}" class="font-semibold">{{ $a->phone }}</a></dd></div>
                    <div><dt class="meta">E-mail</dt><dd><a href="mailto:{{ $a->email }}">{{ $a->email }}</a></dd></div>
                    <div><dt class="meta">Motif</dt><dd>{{ $a->reason }}</dd></div>
                    <div><dt class="meta">Centre</dt><dd>{{ $a->profile?->name ?? $a->site?->name ?? '—' }}</dd></div>
                    <div><dt class="meta">Date souhaitée</dt><dd>{{ $a->preferred_date->translatedFormat('l j F Y') }} à {{ $a->preferred_time }}</dd></div>
                    @if ($a->scheduled_date)<div><dt class="meta">{{ $a->status === 'rescheduled' ? 'Date proposée' : 'Date retenue' }}</dt><dd class="font-semibold text-strong">{{ $a->displayDate() }}</dd></div>@endif
                    @if ($a->message)<div class="sm:col-span-2"><dt class="meta">Message</dt><dd class="whitespace-pre-line">{{ $a->message }}</dd></div>@endif
                </dl>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Historique et commentaires</h2></div>
                <ol class="divide-y divide-line">
                    @forelse ($a->activities as $act)
                        <li class="flex gap-2 px-3 py-2 text-sm">
                            <x-icon :name="['comment' => 'message-square', 'email' => 'mail', 'status' => 'arrow-right-left', 'created' => 'inbox'][$act->type] ?? 'dot'" class="mt-0.5 text-subtle" />
                            <div class="min-w-0">
                                <p class="text-xs text-subtle">{{ $act->created_at->format('d/m/Y H:i') }} · {{ $act->user?->name ?? 'Visiteur' }}@if($act->type === 'comment') · <span class="badge">Interne</span>@endif</p>
                                <p class="whitespace-pre-line">{{ $act->body }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="px-3 py-4 text-sm text-subtle">Aucune activité.</li>
                    @endforelse
                </ol>
                <form method="POST" action="{{ route('admin.appointments.comment', $a) }}" class="card-body border-t border-line">@csrf
                    <x-admin.textarea name="body" label="Commentaire interne" rows="2" maxlength="2000" hint="Visible uniquement par l’équipe." />
                    <button class="btn btn-secondary btn-sm mt-2"><x-icon name="message-square-plus" /> Ajouter</button>
                </form>
            </div>
        </div>

        <div class="space-y-3">
            @if ($transitions)
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Traiter la demande</h2></div>
                    <form method="POST" action="{{ route('admin.appointments.status', $a) }}" class="card-body space-y-2.5" data-appointment-form>@csrf
                        <fieldset>
                            <legend class="field-label">Action</legend>
                            <div class="space-y-1">
                                @foreach ($transitions as $to)
                                    <label class="flex items-center gap-2 rounded-md border border-line px-2.5 py-1.5 text-sm has-[:checked]:border-primary has-[:checked]:bg-primary-soft/40">
                                        <input type="radio" name="status" value="{{ $to }}" class="radio" @checked(old('status', $transitions[0]) === $to) data-status-option>
                                        <x-icon :name="$actions[$to][1]" /> {{ $actions[$to][0] }}
                                    </label>
                                @endforeach
                            </div>
                            @error('status')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                        </fieldset>
                        <div class="grid grid-cols-2 gap-2" data-date-fields>
                            <x-admin.input name="scheduled_date" type="date" label="Date" :value="($a->scheduled_date ?? $a->preferred_date)->format('Y-m-d')" min="{{ now()->format('Y-m-d') }}" />
                            <div>
                                <label for="f-scheduled_time" class="field-label">Heure</label>
                                <select id="f-scheduled_time" name="scheduled_time" class="field">
                                    @foreach ($slots as $slot)<option value="{{ $slot }}" @selected(old('scheduled_time', $a->scheduled_time ?? $a->preferred_time) === $slot)>{{ $slot }}</option>@endforeach
                                </select>
                                @error('scheduled_time')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                            </div>
                        </div>
                        <x-admin.textarea name="note" label="Message au visiteur (facultatif)" rows="2" maxlength="2000" />
                        @if ($visitorEmails)
                            <x-admin.checkbox name="notify_visitor" label="Informer le visiteur par e-mail" :checked="true" />
                        @else
                            <p class="field-hint">Les e-mails aux visiteurs sont désactivés (Paramètres › Prise de rendez-vous) : contactez-le par téléphone.</p>
                        @endif
                        <button class="btn btn-primary w-full"><x-icon name="check" /> Appliquer</button>
                    </form>
                </div>
            @else
                <div class="card card-body text-sm text-subtle">Ce rendez-vous est clôturé.</div>
            @endif
            <div class="card card-body space-y-1.5 text-sm">
                <h2 class="text-sm">Contacter le demandeur</h2>
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $a->phone) }}" class="btn btn-secondary btn-sm w-full"><x-icon name="phone" /> Appeler</a>
                <a href="https://wa.me/{{ preg_replace('/\D/', '', str_starts_with(trim($a->phone), '+') ? $a->phone : '237'.$a->phone) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm w-full"><x-icon name="message-circle" /> WhatsApp</a>
                <a href="mailto:{{ $a->email }}?subject={{ rawurlencode('Votre rendez-vous '.$a->reference) }}" class="btn btn-secondary btn-sm w-full"><x-icon name="mail" /> E-mail</a>
                @if ($a->handler)<p class="meta pt-1">Traité par {{ $a->handler->name }}, {{ $a->handled_at?->diffForHumans() }}</p>@endif
            </div>
        </div>
    </div>
</x-layouts.admin>
