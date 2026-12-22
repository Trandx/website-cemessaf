@php
    $tabs = ['call' => ['Appel téléphonique', 'phone'], 'whatsapp' => ['Conversation WhatsApp', 'message-circle'], 'form' => ['Formulaire de rendez-vous', 'calendar-check']];
@endphp
<x-layouts.public :seo="$seo">
    <x-page-header title="Prendre rendez-vous" :lead="\App\Support\AppointmentSettings::intro() ?? 'Choisissez le moyen qui vous convient : un appel, un message WhatsApp ou le formulaire en ligne. '.$settings['appointment_note']" :breadcrumbs="['Rendez-vous' => route('appointments.create')]">
        <a href="{{ route('appointments.track') }}" class="btn btn-secondary btn-sm"><x-icon name="search" /> Suivre une demande</a>
    </x-page-header>

    <section class="section-tight">
        <div class="container-site grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,48rem)_minmax(0,1fr)]">
          <div class="min-w-0">
            {{-- Menu horizontal de navigation entre les moyens de contact --}}
            <div class="tabs" role="tablist" aria-label="Moyen de prise de rendez-vous" data-appointment-tabs>
                @foreach ($modes as $m)
                    <a href="{{ route('appointments.create', ['mode' => $m]) }}" role="tab" id="tab-{{ $m }}" aria-controls="panel-{{ $m }}" aria-selected="{{ $mode === $m ? 'true' : 'false' }}" tabindex="{{ $mode === $m ? 0 : -1 }}" class="tab">
                        <x-icon :name="$tabs[$m][1]" /> <span>{{ $tabs[$m][0] }}</span>
                    </a>
                @endforeach
            </div>

            @if (session('success'))<div class="alert alert-success mt-4" role="status"><x-icon name="circle-check" /> {{ session('success') }}</div>@endif

            {{-- 1. Appel téléphonique --}}
            @if (in_array('call', $modes))
                <div id="panel-call" role="tabpanel" aria-labelledby="tab-call" class="mt-4" @if($mode !== 'call') hidden @endif>
                    <p class="text-subtle">Appelez directement le centre ou le service de votre choix.</p>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @forelse ($phoneProfiles as $profile)
                            @php $ch = $profile->channel('phone'); @endphp
                            <li class="card card-body flex flex-col gap-2">
                                <p class="font-bold text-strong">{{ $profile->name }}</p>
                                @if ($profile->description)<p class="meta">{{ $profile->description }}</p>@endif
                                <a href="{{ $ch->href() }}" class="btn btn-primary btn-lg mt-1" data-call-link><x-icon name="phone-call" /> {{ $ch->detail() }}</a>
                            </li>
                        @empty
                            <li class="meta">Aucun numéro n’est configuré pour le moment.</li>
                        @endforelse
                    </ul>
                </div>
            @endif

            {{-- 2. Conversation WhatsApp --}}
            @if (in_array('whatsapp', $modes))
                <div id="panel-whatsapp" role="tabpanel" aria-labelledby="tab-whatsapp" class="mt-4" @if($mode !== 'whatsapp') hidden @endif>
                    @if ($waProfiles->isEmpty())
                        <p class="alert alert-info"><x-icon name="info" /> WhatsApp n’est pas encore disponible : utilisez l’appel ou le formulaire.</p>
                    @else
                        <form method="GET" action="{{ route('appointments.whatsapp') }}" target="_blank" class="card card-body grid gap-3 sm:grid-cols-2" data-wa-form data-template="{{ $waTemplate }}">
                            <fieldset class="sm:col-span-2">
                                <legend class="field-label">Centre ou service</legend>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($waProfiles as $profile)
                                        <label class="channel-btn cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-primary-soft">
                                            <input type="radio" name="profil" value="{{ $profile->id }}" class="checkbox" data-wa="{{ preg_replace('#^https://wa.me/(\d+).*$#', '$1', $profile->channel('whatsapp')->href()) }}" @checked($loop->first)>
                                            <span><span class="block">{{ $profile->name }}</span><span class="meta">{{ $profile->channel('whatsapp')->detail() }}</span></span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <div><label for="wa-motif" class="field-label">Motif</label>
                                <select id="wa-motif" name="motif" class="field"><option value="">Non précisé</option>@foreach ($reasons as $r)<option>{{ $r }}</option>@endforeach</select></div>
                            <div><label for="wa-date" class="field-label">Date souhaitée</label>
                                <input id="wa-date" type="date" name="date" min="{{ $minDate }}" max="{{ $maxDate }}" class="field"></div>
                            <div class="sm:col-span-2"><label for="wa-precision" class="field-label">Précision (facultatif)</label>
                                <input id="wa-precision" name="precision" maxlength="300" class="field" placeholder="Ex. : première consultation, matin de préférence"></div>
                            <div class="sm:col-span-2 rounded-md bg-muted p-3 text-sm">
                                <p class="meta">Message qui sera prérempli :</p>
                                <p class="mt-1 text-strong" data-wa-preview>{{ $waTemplate }}</p>
                            </div>
                            <div class="sm:col-span-2">
                                <a href="{{ $waProfiles->first()->channel('whatsapp')->href($waTemplate) }}" target="_blank" rel="noopener noreferrer" class="btn btn-lg ch-whatsapp text-white" data-wa-open><x-icon name="message-circle" /> Ouvrir la conversation WhatsApp</a>
                                <noscript><button class="btn btn-secondary">Ouvrir WhatsApp</button></noscript>
                            </div>
                        </form>
                    @endif
                </div>
            @endif

            {{-- 3. Formulaire --}}
            @if (in_array('form', $modes))
                <div id="panel-form" role="tabpanel" aria-labelledby="tab-form" class="mt-4" @if($mode !== 'form') hidden @endif>
                    @if ($errors->any())
                        <div class="alert alert-danger mb-4" role="alert"><x-icon name="circle-alert" />
                            <div><p class="font-bold">La demande n’a pas été envoyée.</p><ul class="mt-1 list-disc pl-4 text-sm font-normal">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
                    @endif
                    <form method="POST" action="{{ route('appointments.store') }}" class="card card-body grid gap-3 sm:grid-cols-2" novalidate>
                        @csrf
                        <input type="hidden" name="started_at" value="{{ $startedAt }}">
                        <div class="absolute -left-[9999px]" aria-hidden="true"><label for="website">Ne pas remplir</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>

                        <div class="sm:col-span-2">
                            <label for="contact_profile_id" class="field-label">Centre ou service *</label>
                            <select id="contact_profile_id" name="contact_profile_id" class="field" required @error('contact_profile_id') aria-invalid="true" @enderror>
                                @foreach ($profiles as $p)<option value="{{ $p->id }}" @selected((int) old('contact_profile_id', $selectedProfile) === $p->id)>{{ $p->name }}</option>@endforeach
                            </select>
                        </div>
                        @foreach ([['name', 'Nom et prénom *', 'text', 'name'], ['email', 'Adresse électronique *', 'email', 'email'], ['phone', 'Téléphone *', 'tel', 'tel']] as [$f, $l, $t, $ac])
                            <div @class(['sm:col-span-2' => $f === 'name'])>
                                <label for="{{ $f }}" class="field-label">{{ $l }}</label>
                                <input id="{{ $f }}" name="{{ $f }}" type="{{ $t }}" autocomplete="{{ $ac }}" value="{{ old($f) }}" class="field" required @error($f) aria-invalid="true" aria-describedby="{{ $f }}-err" @enderror>
                                @error($f)<p class="field-error" id="{{ $f }}-err"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                            </div>
                        @endforeach
                        <div>
                            <label for="reason" class="field-label">Motif du rendez-vous *</label>
                            <select id="reason" name="reason" class="field" required @error('reason') aria-invalid="true" @enderror><option value="">Choisissez</option>@foreach ($reasons as $r)<option @selected(old('reason') === $r)>{{ $r }}</option>@endforeach</select>
                            @error('reason')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="preferred_date" class="field-label">Date souhaitée *</label>
                            <input id="preferred_date" type="date" name="preferred_date" min="{{ $minDate }}" max="{{ $maxDate }}" value="{{ old('preferred_date') }}" class="field" required @error('preferred_date') aria-invalid="true" @enderror>
                            @error('preferred_date')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="preferred_time" class="field-label">Heure souhaitée *</label>
                            <select id="preferred_time" name="preferred_time" class="field" required @error('preferred_time') aria-invalid="true" @enderror><option value="">Choisissez</option>@foreach ($slots as $s)<option @selected(old('preferred_time') === $s)>{{ $s }}</option>@endforeach</select>
                            @error('preferred_time')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="message" class="field-label">Message complémentaire</label>
                            <textarea id="message" name="message" rows="3" maxlength="2000" class="field" aria-describedby="msg-hint">{{ old('message') }}</textarea>
                            <p class="field-hint" id="msg-hint">N’indiquez pas d’informations médicales détaillées.</p>
                        </div>
                        <label class="flex items-start gap-2 text-sm sm:col-span-2">
                            <input type="checkbox" name="consent" value="1" class="checkbox mt-0.5" @checked(old('consent')) required>
                            <span>J’accepte que mes informations soient utilisées pour traiter ma demande. <a href="{{ route('information.show', 'confidentialite') }}">En savoir plus</a></span>
                        </label>
                        @error('consent')<p class="field-error sm:col-span-2"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                        @error('throttle')<p class="field-error sm:col-span-2"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                        <div class="sm:col-span-2 flex flex-wrap items-center gap-3">
                            <button class="btn btn-primary"><x-icon name="send" /> Envoyer la demande</button>
                            <span class="meta">Vous recevrez un accusé de réception avec une référence de suivi.</span>
                        </div>
                    </form>
                </div>
            @endif
          </div>

            <aside class="space-y-3 lg:pt-1" aria-labelledby="rdv-steps">
                <div class="card card-body">
                    <h2 id="rdv-steps" class="text-h4">Après votre demande en ligne</h2>
                    <ol class="mt-3 space-y-3 text-sm">
                        <li class="flex gap-2.5"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-primary-soft text-xs font-bold text-primary">1</span><span>Vous recevez une référence de suivi, à l’écran et par e-mail.</span></li>
                        <li class="flex gap-2.5"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-primary-soft text-xs font-bold text-primary">2</span><span>Le centre confirme le rendez-vous ou vous propose une autre date.</span></li>
                        <li class="flex gap-2.5"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-primary-soft text-xs font-bold text-primary">3</span><span>Vous suivez l’état de la demande avec sa référence et votre adresse électronique.</span></li>
                    </ol>
                    <a href="{{ route('appointments.track') }}" class="btn btn-ghost btn-sm mt-3 -ml-2"><x-icon name="search" /> Suivre une demande</a>
                </div>
                @foreach ($profiles->take(2) as $profile)
                    @if ($profile->site?->opening_hours)
                        <div class="card card-body text-sm">
                            <p class="font-bold text-strong">{{ $profile->name }}</p>
                            <ul class="mt-1.5 space-y-1">@foreach ($profile->site->opening_hours as $slot)<li class="flex gap-2"><x-icon name="clock" class="mt-0.5 text-primary" /> {{ $slot['days'] }} : {{ $slot['hours'] }}</li>@endforeach</ul>
                        </div>
                    @endif
                @endforeach
            </aside>
        </div>
    </section>
</x-layouts.public>
