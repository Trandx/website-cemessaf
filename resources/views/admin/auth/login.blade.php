<x-layouts.auth title="Connexion">
    <p class="mt-2 text-subtle">Accès réservé au personnel habilité du CEMESSAF.</p>
    <form method="POST" action="{{ route('admin.login.store') }}" class="mt-5 space-y-3">
        @csrf
        <x-admin.input name="email" type="email" label="Adresse électronique" autocomplete="username" required autofocus />
        <x-admin.input name="password" type="password" label="Mot de passe" autocomplete="current-password" required />
        <div class="flex items-center justify-between gap-4">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="checkbox"> Rester connecté</label>
            <a href="{{ route('admin.password.request') }}" class="text-sm font-medium">Mot de passe oublié ?</a>
        </div>
        <button class="btn btn-primary w-full"><x-icon name="log-in" /> Se connecter</button>
    </form>
    <p class="meta mt-6"><a href="{{ route('home') }}" class="link-quiet">Revenir au site public</a></p>
</x-layouts.auth>
