<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Support\Notifier;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationSettingsController extends Controller
{
    use HandlesContent;

    public function edit(): View
    {
        $this->authorize('settings.manage');

        return view('admin.settings.notifications', ['types' => Notifier::TYPES, 's' => Settings::all()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('settings.manage');
        $values = [];
        foreach (array_keys(Notifier::TYPES) as $type) {
            $request->validate(["notify_{$type}_emails" => ['nullable', 'string', 'max:1000']]);
            $emails = array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) $request->input("notify_{$type}_emails"))));
            foreach ($emails as $email) {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return back()->withInput()->withErrors(["notify_{$type}_emails" => "« {$email} » n’est pas une adresse valide."]);
                }
            }
            $values["notify_{$type}_mail"] = $request->boolean("notify_{$type}_mail") ? '1' : '0';
            $values["notify_{$type}_emails"] = implode(', ', $emails);
        }
        Settings::put($values);
        $this->audit('settings.updated', 'Paramètres de notification', null);

        return back()->with('success', 'Paramètres de notification enregistrés.');
    }
}
