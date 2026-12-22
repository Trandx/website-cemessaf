<x-layouts.auth title="Mot de passe oublié">
    <p class="mt-2 text-subtle">Indiquez l’adresse de votre compte : vous recevrez un lien valable 60 minutes pour choisir un nouveau mot de passe.</p>
    <form method="POST" action="{{ route('admin.password.email') }}" class="mt-5 space-y-3">
        @csrf
        <x-admin.input name="email" type="email" label="Adresse électronique" autocomplete="username" required autofocus />
        <button class="btn btn-primary w-full"><x-icon name="mail" /> Envoyer le lien</button>
    </form>
    <p class="mt-5"><a href="{{ route('admin.login') }}">Revenir à la connexion</a></p>
</x-layouts.auth>
