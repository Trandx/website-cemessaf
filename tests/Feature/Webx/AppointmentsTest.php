<?php

namespace Tests\Feature\Webx;

use App\Enums\Role;
use App\Models\Appointment;
use App\Notifications\AppointmentReceived;
use App\Notifications\AppointmentStatusChanged;
use App\Notifications\NewAppointmentRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesContactProfiles;
use Tests\TestCase;

/** WX-13 à WX-15 : prise de rendez-vous (appel, WhatsApp, formulaire) et traitement. */
class AppointmentsTest extends TestCase
{
    use CreatesContactProfiles, RefreshDatabase;

    private function payload(int $profileId, array $overrides = []): array
    {
        return array_merge([
            'contact_profile_id' => $profileId, 'name' => 'Awa Ngono', 'email' => 'awa@example.com', 'phone' => '+237 699 11 22 33',
            'reason' => 'Contrôle ou suivi', 'preferred_date' => now()->addDays(3)->toDateString(), 'preferred_time' => '09:30',
            'message' => 'Premier rendez-vous.', 'consent' => '1', 'website' => '', 'started_at' => encrypt(time() - 30),
        ], $overrides);
    }

    protected function setUp(): void
    {
        parent::setUp();
        \App\Support\Settings::put(['appointments_reasons' => "Consultation\nContrôle ou suivi"]);
    }

    public function test_page_offers_call_whatsapp_and_form_tabs(): void
    {
        $this->contactProfile();
        $this->get(route('appointments.create'))->assertOk()
            ->assertSee('role="tablist"', false)
            ->assertSee('tel:+237699000001', false)
            ->assertSee('Formulaire', false);
    }

    public function test_inactive_whatsapp_channel_is_never_offered(): void
    {
        $profile = $this->contactProfile([], whatsapp: false);
        $this->get(route('appointments.create'))->assertOk()->assertDontSee('wa.me/237699000001', false);
        $this->get(route('appointments.whatsapp', ['profil' => $profile->id]))->assertNotFound();
    }

    public function test_whatsapp_link_is_prefilled_with_reason_and_date(): void
    {
        $profile = $this->contactProfile();
        $response = $this->get(route('appointments.whatsapp', ['profil' => $profile->id, 'motif' => 'Consultation', 'date' => now()->addDays(2)->toDateString()]));
        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/237699000001?text=', $response->headers->get('Location'));
        $this->assertStringContainsString(rawurlencode('Motif : Consultation'), $response->headers->get('Location'));
    }

    public function test_form_request_is_stored_notified_and_trackable(): void
    {
        Notification::fake();
        $admin = $this->user(Role::Admin);
        $profile = $this->contactProfile();

        $response = $this->post(route('appointments.store'), $this->payload($profile->id));

        $appointment = Appointment::query()->firstOrFail();
        $response->assertRedirect(route('appointments.show', $appointment->reference));
        $this->assertMatchesRegularExpression('/^RDV-'.now()->format('ym').'-[A-Z2-9]{5}$/', $appointment->reference);
        $this->assertSame('pending', $appointment->status);
        Notification::assertSentTo($admin, NewAppointmentRequest::class);
        Notification::assertSentTo(new AnonymousNotifiable, AppointmentReceived::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === ['awa@example.com' => 'Awa Ngono']);

        $this->get(route('appointments.show', $appointment->reference))->assertOk()->assertSee($appointment->reference)->assertSee('En attente');
    }

    public function test_tracking_requires_reference_and_matching_email(): void
    {
        $profile = $this->contactProfile();
        $this->post(route('appointments.store'), $this->payload($profile->id));
        $ref = Appointment::query()->value('reference');
        $this->flushSession();

        $this->get(route('appointments.show', $ref))->assertRedirect(route('appointments.track'));
        $this->post(route('appointments.lookup'), ['reference' => $ref, 'email' => 'autre@example.com'])->assertSessionHasErrors('reference');
        $this->post(route('appointments.lookup'), ['reference' => strtolower($ref), 'email' => 'AWA@example.com'])->assertRedirect(route('appointments.show', $ref));
    }

    public function test_validation_and_anti_bot(): void
    {
        $profile = $this->contactProfile();
        $this->post(route('appointments.store'), $this->payload($profile->id, ['preferred_date' => now()->subDay()->toDateString(), 'email' => 'pas-un-email', 'reason' => 'Inventé']))
            ->assertSessionHasErrors(['preferred_date', 'email', 'reason']);
        $this->post(route('appointments.store'), $this->payload($profile->id, ['website' => 'http://spam.test']))->assertSessionHas('success');
        $this->post(route('appointments.store'), $this->payload($profile->id, ['started_at' => encrypt(time())]))->assertSessionHas('success');
        $this->assertSame(0, Appointment::query()->count());
    }

    public function test_admin_confirms_reschedules_and_completes_with_history(): void
    {
        Notification::fake();
        $profile = $this->contactProfile();
        $this->post(route('appointments.store'), $this->payload($profile->id));
        $appointment = Appointment::query()->firstOrFail();
        $editor = $this->user(Role::Editor);

        $this->actingAs($editor)->post(route('admin.appointments.status', $appointment), [
            'status' => 'rescheduled', 'scheduled_date' => now()->addDays(5)->toDateString(), 'scheduled_time' => '10:00', 'note' => 'Le médecin est absent ce jour-là.', 'notify_visitor' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('rescheduled', $appointment->fresh()->status);
        $this->assertSame('10:00', $appointment->fresh()->scheduled_time);
        Notification::assertSentTo(new AnonymousNotifiable, AppointmentStatusChanged::class);

        $this->actingAs($editor)->post(route('admin.appointments.status', $appointment), ['status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->actingAs($editor)->post(route('admin.appointments.comment', $appointment), ['body' => 'Patient prévenu par téléphone.']);
        $this->actingAs($editor)->post(route('admin.appointments.status', $appointment), ['status' => 'completed'])->assertSessionHasNoErrors();

        $appointment->refresh();
        $this->assertSame('completed', $appointment->status);
        $this->assertSame(6, $appointment->activities()->count()); // dépôt, report, e-mail, confirmation, commentaire, effectué
        $this->assertFalse($appointment->activities()->where('type', 'comment')->value('visible_to_visitor'));

        // Statut final : plus de transition possible ; le commentaire interne n'est pas visible du visiteur.
        $this->actingAs($editor)->post(route('admin.appointments.status', $appointment), ['status' => 'pending'])->assertSessionHasErrors('status');
        $this->get(route('appointments.show', $appointment->reference))->assertDontSee('Patient prévenu par téléphone.');
    }

    public function test_submissions_are_rate_limited(): void
    {
        $profile = $this->contactProfile();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('appointments.store'), $this->payload($profile->id, ['email' => "p{$i}@example.com"]));
        }
        $this->post(route('appointments.store'), $this->payload($profile->id))->assertSessionHasErrors('throttle');
        $this->assertSame(5, Appointment::query()->count());
    }

    public function test_admin_list_search_and_filters(): void
    {
        $profile = $this->contactProfile();
        $this->post(route('appointments.store'), $this->payload($profile->id));
        $this->post(route('appointments.store'), $this->payload($profile->id, ['name' => 'Jean Mbarga', 'email' => 'jean@example.com']));
        Appointment::query()->where('name', 'Jean Mbarga')->update(['status' => 'confirmed']);
        $editor = $this->user(Role::Editor);

        $this->actingAs($editor)->get(route('admin.appointments.index', ['q' => 'Mbarga']))->assertOk()->assertSee('Jean Mbarga')->assertDontSee('Awa Ngono');
        $this->actingAs($editor)->get(route('admin.appointments.index', ['statut' => 'pending']))->assertSee('Awa Ngono')->assertDontSee('Jean Mbarga');
        $this->actingAs($this->user(Role::Contributor))->get(route('admin.appointments.index'))->assertForbidden();
    }
}
