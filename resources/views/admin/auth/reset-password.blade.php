<x-layouts.auth title="Nouveau mot de passe">
    <form method="POST" action="{{ route('admin.password.update') }}" class="mt-5 space-y-3">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-admin.input name="email" type="email" label="Adresse électronique" :value="$email" autocomplete="username" required />
        <x-admin.input name="password" type="password" label="Nouveau mot de passe" autocomplete="new-password" required hint="12 caractères minimum, avec majuscules, minuscules, chiffres et symboles." />
        <x-admin.input name="password_confirmation" type="password" label="Confirmation" autocomplete="new-password" required />
        <button class="btn btn-primary w-full"><x-icon name="key-round" /> Enregistrer le mot de passe</button>
    </form>
</x-layouts.auth>
