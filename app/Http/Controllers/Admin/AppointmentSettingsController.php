<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Support\AppointmentSettings;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentSettingsController extends Controller
{
    use HandlesContent;

    public function edit(): View
    {
        $this->authorize('settings.manage');

        return view('admin.settings.appointments', ['s' => Settings::all(), 'reasons' => implode("\n", AppointmentSettings::reasons())]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('settings.manage');
        $data = $request->validate([
            'appointments_intro' => ['nullable', 'string', 'max:300'],
            'appointments_reasons' => ['required', 'string', 'max:2000'],
            'appointments_whatsapp_message' => ['required', 'string', 'max:300'],
            'appointments_min_days' => ['required', 'integer', 'min:0', 'max:30'],
            'appointments_max_days' => ['required', 'integer', 'min:7', 'max:365'],
            'appointments_slot_start' => ['required', 'date_format:H:i'],
            'appointments_slot_end' => ['required', 'date_format:H:i', 'after:appointments_slot_start'],
        ], [], ['appointments_reasons' => 'motifs', 'appointments_whatsapp_message' => 'message WhatsApp', 'appointments_slot_end' => 'heure de fin']);

        foreach (['call', 'whatsapp', 'form'] as $mode) {
            $data["appointments_{$mode}_enabled"] = $request->boolean("appointments_{$mode}_enabled") ? '1' : '0';
        }
        if (! in_array('1', [$data['appointments_call_enabled'], $data['appointments_whatsapp_enabled'], $data['appointments_form_enabled']], true)) {
            return back()->withInput()->withErrors(['appointments_form_enabled' => 'Gardez au moins un moyen de prise de rendez-vous.']);
        }
        $data['appointments_visitor_emails'] = $request->boolean('appointments_visitor_emails') ? '1' : '0';
        Settings::put(array_map('strval', $data));
        $this->audit('settings.updated', 'Paramètres de prise de rendez-vous', null, ['keys' => array_keys($data)]);

        return back()->with('success', 'Paramètres de prise de rendez-vous enregistrés.');
    }
}
