<x-layouts.public :seo="$seo">
    <x-page-header title="Contact et rendez-vous" lead="Prenez rendez-vous en ligne, par téléphone ou sur WhatsApp. Vous pouvez aussi nous écrire : le centre concerné vous répondra." :breadcrumbs="['Contact' => route('contact')]" />

    <section id="rendez-vous" class="section pb-0" aria-labelledby="rdv-title">
        <div class="container-site">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="rdv-title">Prendre rendez-vous</h2>
                    <p class="lead mt-2">{{ $settings['appointment_note'] }}</p>
                </div>
                @module('appointments')<a href="{{ route('appointments.create') }}" class="btn btn-primary"><x-icon name="calendar-check" /> Demander un rendez-vous en ligne</a>@endmodule
            </div>
            <div class="mt-5 grid gap-4 lg:grid-cols-2">
                @foreach ($sites as $site)
                    <article class="card overflow-hidden" aria-labelledby="c-{{ $site->id }}">
                        <div class="card-body">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 id="c-{{ $site->id }}" class="text-h3">{{ $site->city }}</h3>
                                    <p class="meta">{{ $site->neighborhood }}</p>
                                </div>
                                <span class="flex flex-wrap gap-1">@foreach ($site->specialties ?? [] as $sp)<span class="badge badge-primary">{{ $sp }}</span>@endforeach</span>
                            </div>
                            <div class="mt-4 flex flex-wrap gap-3">
                                @foreach ($site->phones ?? [] as $phone)
                                    <a href="{{ tel_link($phone) }}" class="btn {{ $loop->first ? 'btn-primary' : 'btn-secondary' }}"><x-icon name="phone" /> {{ $phone }}</a>
                                @endforeach
                            </div>
                            <ul class="mt-4 space-y-2 text-sm [--icon-size:1.05rem]">
                                <li class="flex gap-3"><x-icon name="map-pin" class="mt-0.5 text-primary" /><span>{{ $site->address }}@if($site->address_details)<br><span class="text-subtle">{{ $site->address_details }}</span>@endif</span></li>
                                @foreach ($site->emails ?? [] as $email)<li class="flex gap-3"><x-icon name="mail" class="mt-0.5 text-primary" /><a href="mailto:{{ $email }}" class="break-all">{{ $email }}</a></li>@endforeach
                                @foreach ($site->opening_hours ?? [] as $slot)<li class="flex gap-3"><x-icon name="clock" class="mt-0.5 text-primary" />{{ $slot['days'] }} : {{ $slot['hours'] }}</li>@endforeach
                            </ul>
                        </div>
                        @if ($site->mapEmbedUrl())
                            <iframe src="{{ $site->mapEmbedUrl() }}" title="Carte : CEMESSAF {{ $site->city }}" loading="lazy" referrerpolicy="no-referrer" class="aspect-[16/7] w-full border-t border-line bg-sunken"></iframe>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="formulaire" class="section" aria-labelledby="form-title">
        <div class="container-site grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div>
                <h2 id="form-title">Nous écrire</h2>
                <p class="mt-3 text-subtle">Les champs marqués d’un astérisque (*) sont obligatoires.</p>

                @if (session('success'))
                    <div class="alert alert-success mt-5" role="status"><x-icon name="circle-check" /> {{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger mt-5" role="alert" tabindex="-1" id="form-errors">
                        <x-icon name="circle-alert" />
                        <div><p class="font-bold">Le message n’a pas été envoyé. Corrigez les points suivants :</p>
                            <ul class="mt-2 list-disc pl-5 text-sm font-normal">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    </div>
                @endif

                <form method="POST" action="{{ route('contact.store') }}#formulaire" class="mt-5 grid gap-4 sm:grid-cols-2" novalidate>
                    @csrf
                    <input type="hidden" name="started_at" value="{{ $startedAt }}">
                    {{-- Champ piège anti-spam : invisible pour les personnes, rempli par les robots --}}
                    <div class="absolute -left-[9999px]" aria-hidden="true">
                        <label for="website">Ne pas remplir ce champ</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="site_id" class="field-label">Centre concerné *</label>
                        <select id="site_id" name="site_id" class="field" required @error('site_id') aria-invalid="true" aria-describedby="site_id-error" @enderror>
                            <option value="">Choisissez un centre</option>
                            @foreach ($sites as $site)
                                <option value="{{ $site->id }}" @selected((int) old('site_id', $selectedSite) === $site->id)>{{ $site->city }}, {{ $site->neighborhood }}</option>
                            @endforeach
                        </select>
                        @error('site_id')<p class="field-error" id="site_id-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                    </div>

                    @foreach ([
                        ['name', 'Nom et prénom *', 'text', 'name', true],
                        ['email', 'Adresse électronique *', 'email', 'email', true],
                        ['phone', 'Téléphone', 'tel', 'tel', false],
                        ['subject', 'Objet *', 'text', 'off', true],
                    ] as [$field, $label, $type, $autocomplete, $required])
                        <div>
                            <label for="{{ $field }}" class="field-label">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field) }}" autocomplete="{{ $autocomplete }}" class="field"
                                   @if($required) required @endif maxlength="{{ $field === 'phone' ? 32 : ($field === 'subject' ? 150 : 190) }}"
                                   @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                            @if ($field === 'phone')<p class="field-hint">Pour être rappelé plus vite, par exemple +237 6XX XX XX XX.</p>@endif
                            @error($field)<p class="field-error" id="{{ $field }}-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                        </div>
                    @endforeach

                    <div class="sm:col-span-2">
                        <label for="message" class="field-label">Message *</label>
                        <textarea id="message" name="message" rows="6" class="field" required maxlength="5000" aria-describedby="message-hint @error('message') message-error @enderror" @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                        <p class="field-hint" id="message-hint">N’indiquez pas d’informations médicales détaillées : pour toute question sur votre santé, appelez le centre.</p>
                        @error('message')<p class="field-error" id="message-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="flex items-start gap-3">
                            <input type="checkbox" name="consent" value="1" class="checkbox mt-1" @checked(old('consent')) required @error('consent') aria-invalid="true" aria-describedby="consent-error" @enderror>
                            <span>J’accepte que mes informations soient utilisées uniquement pour répondre à ma demande. <a href="{{ route('information.show', 'confidentialite') }}">En savoir plus</a></span>
                        </label>
                        @error('consent')<p class="field-error" id="consent-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                        @error('throttle')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <button type="submit" class="btn btn-primary"><x-icon name="send" /> Envoyer le message</button>
                    </div>
                </form>
            </div>

            <aside class="space-y-4">
                <div class="card card-body bg-muted">
                    <h2 class="text-h4">Bon à savoir</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li class="flex gap-3"><x-icon name="circle-check" class="mt-0.5 text-secondary" /> {{ $settings['appointment_note'] }}</li>
                        <li class="flex gap-3"><x-icon name="circle-check" class="mt-0.5 text-secondary" /> Chaque centre propose l’ophtalmologie et les soins bucco-dentaires.</li>
                        <li class="flex gap-3"><x-icon name="triangle-alert" class="mt-0.5 text-accent" /> En cas d’urgence, rendez-vous directement dans le centre de santé le plus proche.</li>
                    </ul>
                </div>
            </aside>
        </div>
    </section>
</x-layouts.public>
