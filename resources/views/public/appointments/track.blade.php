<x-layouts.public :seo="$seo">
    <x-page-header title="Suivre une demande de rendez-vous" lead="Saisissez la référence reçue par e-mail et l’adresse utilisée lors de la demande." :breadcrumbs="['Rendez-vous' => route('appointments.create'), 'Suivi' => url()->current()]" />
    <section class="section-tight">
        <form method="POST" action="{{ route('appointments.lookup') }}" class="container-site card card-body grid max-w-xl gap-3" novalidate>
            @csrf
            <div><label for="reference" class="field-label">Référence</label>
                <input id="reference" name="reference" value="{{ old('reference') }}" placeholder="RDV-2612-ABCDE" class="field uppercase" required autocomplete="off" @error('reference') aria-invalid="true" aria-describedby="ref-err" @enderror>
                @error('reference')<p class="field-error" id="ref-err"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror</div>
            <div><label for="email" class="field-label">Adresse électronique</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="field" required autocomplete="email"></div>
            <button class="btn btn-primary"><x-icon name="search" /> Consulter</button>
        </form>
    </section>
</x-layouts.public>
