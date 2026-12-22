<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Paramètres › Sécurité et permissions : matrice des droits (super administrateur uniquement). */
class PermissionController extends Controller
{
    use HandlesContent;

    public function edit(): View
    {
        $this->authorize('permissions.manage');

        return view('admin.settings.permissions', [
            'groups' => config('permissions.groups'),
            'matrix' => Permissions::matrix(),
            'roles' => [Role::Admin, Role::Editor, Role::Contributor],
            'without2fa' => User::query()->where('is_active', true)->whereNull('two_factor_confirmed_at')->whereIn('role', ['super_admin', 'admin'])->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('permissions.manage');
        if ($request->boolean('reset')) {
            Permissions::reset();
            $this->audit('permissions.reset', 'Matrice des permissions réinitialisée');

            return back()->with('success', 'Permissions par défaut restaurées.');
        }
        $matrix = [];
        foreach (['admin', 'editor', 'contributor'] as $role) {
            $matrix[$role] = array_values(array_intersect((array) $request->input("matrix.$role", []), array_keys(Permissions::all())));
        }
        $before = Permissions::matrix();
        Permissions::save($matrix);
        $changes = [];
        foreach ($matrix as $role => $perms) {
            $added = array_diff($perms, $before[$role] ?? []);
            $removed = array_diff($before[$role] ?? [], $perms);
            if ($added || $removed) {
                $changes[$role] = ['ajoutées' => array_values($added), 'retirées' => array_values($removed)];
            }
        }
        $this->audit('permissions.updated', 'Modification de la matrice des permissions', null, $changes);

        return back()->with('success', 'Permissions enregistrées. Elles s’appliquent immédiatement.');
    }
}
