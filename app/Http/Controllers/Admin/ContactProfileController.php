<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\ContactChannel;
use App\Models\ContactProfile;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Profils de contact et leurs canaux (téléphone, WhatsApp, Telegram…). */
class ContactProfileController extends Controller
{
    use HandlesContent;

    public function index(): View
    {
        $this->authorize('contacts.manage');

        return view('admin.contacts.index', ['profiles' => ContactProfile::query()->with('channels', 'site')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        $this->authorize('contacts.manage');

        return view('admin.contacts.form', ['profile' => new ContactProfile(['country_code' => '+237', 'is_active' => true, 'show_in_widget' => true]), 'sites' => Site::query()->orderBy('sort_order')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('contacts.manage');
        $profile = DB::transaction(fn () => $this->save(new ContactProfile, $request));
        $this->audit('contact.created', "Création du profil de contact « {$profile->name} »", $profile);

        return redirect()->route('admin.contacts.edit', $profile)->with('success', 'Profil de contact enregistré.');
    }

    public function edit(ContactProfile $contact): View
    {
        $this->authorize('contacts.manage');

        return view('admin.contacts.form', ['profile' => $contact->load('channels'), 'sites' => Site::query()->orderBy('sort_order')->get()]);
    }

    public function update(Request $request, ContactProfile $contact): RedirectResponse
    {
        $this->authorize('contacts.manage');
        DB::transaction(fn () => $this->save($contact, $request));
        $this->audit('contact.updated', "Modification du profil de contact « {$contact->name} »", $contact);

        return redirect()->route('admin.contacts.edit', $contact)->with('success', 'Profil de contact mis à jour.');
    }

    public function destroy(ContactProfile $contact): RedirectResponse
    {
        $this->authorize('contacts.manage');
        $contact->delete();
        $this->audit('contact.deleted', "Suppression du profil de contact « {$contact->name} »", $contact);

        return redirect()->route('admin.contacts.index')->with('success', 'Profil supprimé.');
    }

    private function save(ContactProfile $profile, Request $request): ContactProfile
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'country_code' => ['required', 'string', 'regex:/^\+\d{1,4}$/'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+().\s-]{6,32}$/'],
            'site_id' => ['nullable', 'integer', Rule::exists('sites', 'id')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'channels' => ['nullable', 'array', 'max:20'],
            'channels.*.id' => ['nullable', 'integer'],
            'channels.*.type' => ['required', Rule::in(array_keys(ContactChannel::TYPES))],
            'channels.*.label' => ['nullable', 'string', 'max:80'],
            'channels.*.value' => ['nullable', 'string', 'max:190'],
            'channels.*.url' => ['nullable', 'string', 'max:255', 'regex:#^(https://|mailto:|tel:|sms:)#'],
            'channels.*.prefilled_message' => ['nullable', 'string', 'max:500'],
            'channels.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'channels.*.remove' => ['nullable', 'boolean'],
        ], [
            'country_code.regex' => 'L’indicatif doit commencer par + suivi de 1 à 4 chiffres (ex. +237).',
            'channels.*.url.regex' => 'L’URL doit commencer par https://, mailto:, tel: ou sms:.',
        ], ['name' => 'nom', 'country_code' => 'indicatif', 'phone' => 'numéro', 'channels.*.type' => 'type de canal']);

        $profile->fill(collect($data)->except('channels')->all() + [
            'is_active' => $request->boolean('is_active'),
            'show_in_widget' => $request->boolean('show_in_widget'),
            'use_for_appointments' => $request->boolean('use_for_appointments'),
        ])->save();

        $keep = [];
        foreach ($data['channels'] ?? [] as $i => $row) {
            if (! empty($row['remove'])) {
                continue;
            }
            $channel = ! empty($row['id']) ? $profile->channels()->find($row['id']) : null;
            $channel ??= new ContactChannel(['contact_profile_id' => $profile->id]);
            $channel->fill(collect($row)->only(['type', 'label', 'value', 'url', 'prefilled_message'])->all() + [
                'sort_order' => $row['sort_order'] ?? $i,
                'is_active' => (bool) $request->input("channels.$i.is_active", false),
            ]);
            $channel->contact_profile_id = $profile->id;
            $channel->save();
            $keep[] = $channel->id;
        }
        $profile->channels()->whereNotIn('id', $keep)->delete();

        return $profile;
    }
}
