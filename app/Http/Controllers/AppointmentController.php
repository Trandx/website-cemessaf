<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppointmentRequest;
use App\Models\Appointment;
use App\Models\ContactProfile;
use App\Notifications\AppointmentReceived;
use App\Notifications\NewAppointmentRequest;
use App\Services\AuditLogger;
use App\Support\AppointmentSettings;
use App\Support\Notifier;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/**
 * Prise de rendez-vous : appel téléphonique, conversation WhatsApp ou formulaire,
 * puis suivi de la demande par référence + adresse électronique.
 */
class AppointmentController extends Controller
{
    public function create(Request $request): View
    {
        $modes = AppointmentSettings::modes();
        $mode = in_array($request->query('mode'), $modes, true) ? $request->query('mode') : ($modes[0] ?? 'form');
        $profiles = ContactProfile::query()->active()->where('use_for_appointments', true)->with(['activeChannels', 'site'])->get();

        return view('public.appointments.create', [
            'modes' => $modes,
            'mode' => $mode,
            'profiles' => $profiles,
            'phoneProfiles' => $profiles->filter(fn ($p) => $p->channel('phone')),
            'waProfiles' => $profiles->filter(fn ($p) => $p->channel('whatsapp')),
            'selectedProfile' => (int) $request->query('profil', $profiles->first()?->id),
            'reasons' => AppointmentSettings::reasons(),
            'slots' => AppointmentSettings::timeSlots(),
            'minDate' => now()->addDays(AppointmentSettings::minDays())->toDateString(),
            'maxDate' => now()->addDays(AppointmentSettings::maxDays())->toDateString(),
            'waTemplate' => AppointmentSettings::whatsappTemplate(),
            'startedAt' => encrypt(time()),
            'seo' => Seo::make('Prendre rendez-vous', 'Prenez rendez-vous par téléphone, par WhatsApp ou en ligne. Suivez ensuite votre demande avec sa référence.'),
        ]);
    }

    /** Lien WhatsApp composé côté serveur (repli sans JavaScript). */
    public function whatsapp(Request $request): RedirectResponse
    {
        $profile = ContactProfile::query()->active()->where('use_for_appointments', true)->findOrFail($request->integer('profil'));
        $channel = $profile->channel('whatsapp') ?? abort(404);
        $text = AppointmentSettings::whatsappTemplate();
        if (in_array($request->query('motif'), AppointmentSettings::reasons(), true)) {
            $text .= ' Motif : '.$request->query('motif').'.';
        }
        if ($request->filled('date') && strtotime((string) $request->query('date'))) {
            $text .= ' Date souhaitée : '.\Carbon\Carbon::parse($request->query('date'))->translatedFormat('l j F').'.';
        }
        $extra = trim(mb_substr(strip_tags((string) $request->query('precision')), 0, 300));

        return redirect()->away($channel->href(trim($text.' '.$extra)));
    }

    public function store(AppointmentRequest $request, AuditLogger $audit): RedirectResponse
    {
        if ($request->looksLikeSpam()) {
            $audit->security('appointment.spam', 'Demande de rendez-vous rejetée (piège anti-robots).');

            return redirect()->route('appointments.create', ['mode' => 'form'])->with('success', 'Merci, votre demande a été envoyée.');
        }

        $data = $request->validated();
        $profile = ContactProfile::query()->find($data['contact_profile_id']);
        $appointment = Appointment::create([
            'contact_profile_id' => $profile->id,
            'site_id' => $profile->site_id,
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'reason' => $data['reason'],
            'preferred_date' => $data['preferred_date'], 'preferred_time' => $data['preferred_time'], 'message' => $data['message'] ?? null,
            'status' => 'pending', 'ip_address' => $request->ip(),
        ]);
        $appointment->activities()->create(['type' => 'status', 'to_status' => 'pending', 'body' => 'Demande déposée en ligne.', 'visible_to_visitor' => true]);

        Notifier::send('appointments', new NewAppointmentRequest($appointment));
        if (AppointmentSettings::visitorEmails()) {
            Notification::route('mail', [$appointment->email => $appointment->name])->notify(new AppointmentReceived($appointment));
        }

        $request->session()->put('appointment_access.'.$appointment->reference, true);

        return redirect()->route('appointments.show', $appointment->reference)->with('success', 'Votre demande a bien été envoyée.');
    }

    public function show(Request $request, string $reference): View|RedirectResponse
    {
        $appointment = Appointment::query()->where('reference', $reference)->with('profile', 'site')->first();
        if (! $appointment || ! $request->session()->get('appointment_access.'.$reference)) {
            return redirect()->route('appointments.track')->withErrors(['reference' => 'Saisissez votre référence et votre adresse électronique pour consulter la demande.']);
        }

        return view('public.appointments.show', [
            'appointment' => $appointment,
            'history' => $appointment->activities()->where('visible_to_visitor', true)->oldest('id')->get(),
            'seo' => new Seo(title: 'Suivi de votre demande', noindex: true),
        ]);
    }

    public function track(): View
    {
        return view('public.appointments.track', ['seo' => new Seo(title: 'Suivre une demande de rendez-vous', noindex: true)]);
    }

    /** Accès au suivi : référence + adresse électronique (sans divulguer l'existence d'une référence). */
    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:190'],
        ], [], ['reference' => 'référence', 'email' => 'adresse électronique']);
        $appointment = Appointment::query()->where('reference', strtoupper(trim($data['reference'])))->first();

        if (! $appointment || ! hash_equals(mb_strtolower($appointment->email), mb_strtolower(trim($data['email'])))) {
            return back()->withInput()->withErrors(['reference' => 'Aucune demande ne correspond à cette référence et à cette adresse.']);
        }
        $request->session()->put('appointment_access.'.$appointment->reference, true);

        return redirect()->route('appointments.show', $appointment->reference);
    }
}
