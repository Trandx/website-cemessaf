<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    use HandlesContent;

    public function edit(): View
    {
        $this->authorize('manage-settings');

        return view('admin.settings.edit', ['settings' => Settings::all()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('manage-settings');
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:60'],
            'site_full_name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'appointment_note' => ['nullable', 'string', 'max:200'],
            'default_seo_description' => ['nullable', 'string', 'max:320'],
            'youtube_channel_url' => ['nullable', 'url:https', 'max:255', 'regex:#^https://(www\.)?youtube\.com/#'],
            'facebook_url' => ['nullable', 'url:https', 'max:255', 'regex:#^https://([a-z]+\.)?facebook\.com/#'],
        ], [
            'youtube_channel_url.regex' => 'L’adresse doit être celle d’une chaîne youtube.com.',
            'facebook_url.regex' => 'L’adresse doit être celle d’une page facebook.com.',
        ], [
            'site_name' => 'nom court', 'site_full_name' => 'nom complet', 'tagline' => 'slogan', 'appointment_note' => 'mention rendez-vous',
            'default_seo_description' => 'description par défaut', 'youtube_channel_url' => 'chaîne YouTube', 'facebook_url' => 'page Facebook',
        ]);
        Settings::put($data);
        $this->audit('settings.updated', 'Modification des paramètres du site', null, ['keys' => array_keys($data)]);

        return back()->with('success', 'Paramètres enregistrés.');
    }
}
