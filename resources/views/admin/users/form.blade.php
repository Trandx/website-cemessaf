<x-layouts.admin :title="$user->exists ? 'Modifier le compte' : 'Nouveau compte'" :breadcrumbs="['Utilisateurs' => route('admin.users.index')]">
    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-2xl" novalidate>
        @csrf @if($user->exists) @method('PUT') @endif
        <div class="card card-body space-y-3">
            <x-admin.input name="name" label="Nom complet" :value="$user->name" required autocomplete="off" />
            <x-admin.input name="email" type="email" label="Adresse électronique" :value="$user->email" required autocomplete="off" />
            <x-admin.select name="role" label="Rôle" :options="$roles" :value="$user->role" hint="Vous ne pouvez attribuer qu’un rôle inférieur au vôtre." />
            <x-admin.checkbox name="is_active" label="Compte actif" hint="Un compte désactivé ne peut plus se connecter ; ses sessions sont fermées." :checked="$user->is_active" />
        </div>
        <div class="card card-body mt-4 space-y-3">
            <h2 class="text-h4">{{ $user->exists ? 'Changer le mot de passe' : 'Mot de passe' }}</h2>
            <x-admin.input name="password" type="password" label="Mot de passe" autocomplete="new-password" :required="! $user->exists" hint="12 caractères minimum, avec majuscules, minuscules, chiffres et symboles.{{ $user->exists ? ' Laissez vide pour ne pas le modifier.' : '' }}" />
            <x-admin.input name="password_confirmation" type="password" label="Confirmation" autocomplete="new-password" />
        </div>
        <x-admin.form-actions :cancel="route('admin.users.index')" />
    </form>
</x-layouts.admin>
