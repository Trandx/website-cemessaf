<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ContactProfile;
use App\Notifications\AppointmentConfirmedInternal;
use App\Notifications\AppointmentStatusChanged;
use App\Support\AppointmentSettings;
use App\Support\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Traitement des demandes de rendez-vous. */
class AppointmentController extends Controller
{
    use HandlesContent;

    /** Transitions autorisées depuis chaque statut. */
    private const TRANSITIONS = [
        'pending' => ['confirmed', 'refused', 'rescheduled', 'cancelled'],
        'rescheduled' => ['confirmed', 'refused', 'rescheduled', 'cancelled'],
        'confirmed' => ['completed', 'rescheduled', 'cancelled'],
        'refused' => ['pending'],
        'completed' => [],
        'cancelled' => ['pending'],
    ];

    public function index(Request $request): View
    {
        $this->authorize('appointments.manage');
        $status = array_key_exists((string) $request->query('statut'), Appointment::STATUSES) ? $request->query('statut') : null;

        return view('admin.appointments.index', [
            'appointments' => Appointment::query()->with('profile', 'handler')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($request->integer('profil'), fn ($q, $id) => $q->where('contact_profile_id', $id))
                ->when($request->filled('du'), fn ($q) => $q->whereDate('preferred_date', '>=', $request->date('du')))
                ->when($request->filled('au'), fn ($q) => $q->whereDate('preferred_date', '<=', $request->date('au')))
                ->when($request->filled('q'), function ($q) use ($request) {
                    $term = '%'.$request->string('q').'%';
                    $q->where(fn ($w) => $w->whereLike('name', $term)->orWhereLike('email', $term)->orWhereLike('phone', $term)->orWhereLike('reference', $term));
                })
                ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'rescheduled' THEN 1 WHEN 'confirmed' THEN 2 ELSE 3 END")
                ->orderBy('preferred_date')->paginate(\App\Support\Settings::perPage())->withQueryString(),
            'status' => $status,
            'counts' => Appointment::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'profiles' => ContactProfile::query()->where('use_for_appointments', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function show(Appointment $appointment): View
    {
        $this->authorize('appointments.manage');

        return view('admin.appointments.show', [
            'appointment' => $appointment->load('profile.activeChannels', 'site', 'handler', 'activities.user'),
            'transitions' => self::TRANSITIONS[$appointment->status] ?? [],
            'slots' => AppointmentSettings::timeSlots(),
        ]);
    }

    public function status(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('appointments.manage');
        $data = $request->validate([
            'status' => ['required', Rule::in(self::TRANSITIONS[$appointment->status] ?? [])],
            'scheduled_date' => [Rule::requiredIf(in_array($request->input('status'), ['rescheduled'], true)), 'nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'scheduled_time' => [Rule::requiredIf(in_array($request->input('status'), ['rescheduled'], true)), 'nullable', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:2000'],
            'notify_visitor' => ['nullable', 'boolean'],
        ], ['status.in' => 'Ce changement de statut n’est pas possible depuis « '.$appointment->statusLabel().' ».'], ['scheduled_date' => 'nouvelle date', 'scheduled_time' => 'nouvelle heure', 'note' => 'message']);

        $from = $appointment->status;
        $to = $data['status'];
        $appointment->fill(['status' => $to, 'handled_by' => $request->user()->id, 'handled_at' => now()]);
        if ($to === 'confirmed') {
            $appointment->scheduled_date = $data['scheduled_date'] ?? $appointment->scheduled_date ?? $appointment->preferred_date;
            $appointment->scheduled_time = $data['scheduled_time'] ?? $appointment->scheduled_time ?? $appointment->preferred_time;
        } elseif ($to === 'rescheduled') {
            $appointment->scheduled_date = $data['scheduled_date'];
            $appointment->scheduled_time = $data['scheduled_time'];
        }
        $appointment->save();

        $visitorText = match ($to) {
            'confirmed' => 'Rendez-vous confirmé le '.$appointment->displayDate().'.',
            'rescheduled' => 'Nouvelle date proposée : '.$appointment->displayDate().'.',
            'refused' => 'Demande refusée.',
            'completed' => 'Rendez-vous effectué.',
            'cancelled' => 'Rendez-vous annulé.',
            default => 'Demande remise en attente.',
        };
        $appointment->activities()->create(['user_id' => $request->user()->id, 'type' => 'status', 'from_status' => $from, 'to_status' => $to, 'body' => trim($visitorText.' '.($data['note'] ?? '')), 'visible_to_visitor' => true]);

        $notify = $request->boolean('notify_visitor') && AppointmentSettings::visitorEmails() && in_array($to, ['confirmed', 'rescheduled', 'refused', 'cancelled'], true);
        if ($notify) {
            Notification::route('mail', [$appointment->email => $appointment->name])->notify(new AppointmentStatusChanged($appointment, $data['note'] ?? null));
            $appointment->activities()->create(['user_id' => $request->user()->id, 'type' => 'email', 'body' => 'E-mail envoyé au visiteur.']);
        }
        if ($to === 'confirmed') {
            Notifier::send('appointments', new AppointmentConfirmedInternal($appointment, $request->user()->name));
        }
        $this->audit('appointment.status', "Rendez-vous {$appointment->reference} : {$from} → {$to}", $appointment);

        return back()->with('success', 'Statut mis à jour : '.$appointment->statusLabel().'.'.($notify ? ' Le visiteur a été informé par e-mail.' : ''));
    }

    public function comment(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('appointments.manage');
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']], [], ['body' => 'commentaire']);
        $appointment->activities()->create(['user_id' => $request->user()->id, 'type' => 'comment', 'body' => $data['body'], 'visible_to_visitor' => false]);

        return back()->with('success', 'Commentaire interne ajouté.');
    }
}
