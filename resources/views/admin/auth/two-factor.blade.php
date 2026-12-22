<x-layouts.auth title="Vérification en deux étapes">
    <p class="mt-2 text-subtle">Saisissez le code à 6 chiffres affiché par votre application d’authentification.</p>
    <form method="POST" action="{{ route('admin.two-factor.store') }}" class="mt-5 space-y-3">
        @csrf
        <x-admin.input name="code" label="Code de vérification" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" autofocus />
        <button class="btn btn-primary w-full"><x-icon name="shield-check" /> Vérifier</button>
    </form>
    <details class="mt-5">
        <summary class="cursor-pointer font-medium text-primary">Utiliser un code de secours</summary>
        <form method="POST" action="{{ route('admin.two-factor.store') }}" class="mt-4 space-y-4">
            @csrf
            <x-admin.input name="recovery_code" label="Code de secours" autocomplete="off" hint="Chaque code de secours n’est utilisable qu’une seule fois." />
            <button class="btn btn-secondary w-full">Valider le code de secours</button>
        </form>
    </details>
</x-layouts.auth>
