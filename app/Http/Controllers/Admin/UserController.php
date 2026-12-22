<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    use HandlesContent;

    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.users.index', ['users' => User::query()->orderBy('name')->paginate(\App\Support\Settings::perPage())]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.form', ['user' => new User(['role' => Role::Contributor, 'is_active' => true]), 'roles' => $this->assignableRoles()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);
        $user = new User($request->safe()->only(['name', 'email', 'role', 'password']));
        $user->is_active = $request->boolean('is_active');
        $user->email_verified_at = now();
        $user->save();
        $this->audit('user.created', "Création du compte {$user->email} ({$user->role->label()})", $user);

        return redirect()->route('admin.users.index')->with('success', 'Compte créé. Communiquez le mot de passe à son titulaire par un canal sûr.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.form', ['user' => $user, 'roles' => $this->assignableRoles()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);
        $data = $request->safe()->only(['name', 'email', 'role']);
        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
        }
        $this->guardLastSuperAdmin($user, Role::from($data['role']), $request->boolean('is_active'));

        DB::transaction(function () use ($user, $data, $request) {
            $user->fill($data);
            $user->is_active = $request->user()->is($user) ? true : $request->boolean('is_active');
            $user->save();
            // Changement de mot de passe ou désactivation : fermeture des sessions de l'utilisateur.
            if ($request->filled('password') || ! $user->is_active) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });
        $this->audit('user.updated', "Modification du compte {$user->email}", $user, [
            'fields' => $this->changedFields($user), 'password_changed' => $request->filled('password'),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Compte mis à jour.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if(auth()->user()->is($user), 403, 'Vous ne pouvez pas supprimer votre propre compte.');
        $this->authorize('delete', $user);
        $this->guardLastSuperAdmin($user, null, false);
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();
        $this->audit('user.deleted', "Suppression du compte {$user->email}", $user);

        return redirect()->route('admin.users.index')->with('success', 'Compte supprimé.');
    }

    /** @return array<string, string> */
    private function assignableRoles(): array
    {
        return collect(Role::cases())
            ->filter(fn (Role $r) => auth()->user()->can('assignRole', [User::class, $r]))
            ->mapWithKeys(fn (Role $r) => [$r->value => $r->label()])->all();
    }

    /** Il doit toujours rester au moins un super administrateur actif. */
    private function guardLastSuperAdmin(User $user, ?Role $newRole, bool $active): void
    {
        if (! $user->hasRole(Role::SuperAdmin)) {
            return;
        }
        $remaining = User::query()->where('role', Role::SuperAdmin->value)->where('is_active', true)->whereKeyNot($user->id)->count();
        abort_if($remaining === 0 && ($newRole !== Role::SuperAdmin || ! $active), 422, 'Il doit rester au moins un super administrateur actif.');
    }
}
