<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\ContactMessage;
use App\Models\Site;
use App\Notifications\NewContactMessage;
use App\Services\AuditLogger;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function show(Request $request): View
    {
        $sites = Site::query()->active()->get();

        return view('public.contact', [
            'sites' => $sites,
            'selectedSite' => $sites->firstWhere('slug', (string) $request->query('centre'))?->id,
            'startedAt' => encrypt(time()),
            'seo' => Seo::make('Contact et rendez-vous', 'Contactez le CEMESSAF à Yaoundé ou à Douala : téléphones, adresses électroniques, plans d’accès et formulaire de contact.', jsonLd: $sites->map(fn (Site $s) => Seo::clinic($s))->all()),
        ]);
    }

    public function store(ContactRequest $request, AuditLogger $audit): RedirectResponse
    {
        if ($request->looksLikeSpam()) {
            $audit->security('contact.spam', 'Message de contact rejeté (piège anti-spam).');

            // Réponse identique à un succès : ne pas renseigner les robots.
            return redirect()->route('contact')->with('success', 'Merci, votre message a bien été envoyé.');
        }

        $data = $request->validated();
        $message = ContactMessage::create([
            'site_id' => $data['site_id'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);

        $recipients = $message->site?->emails ?? [];
        if ($recipients) {
            try {
                Notification::route('mail', $recipients)->notify(new NewContactMessage($message));
            } catch (\Throwable $e) {
                // Le message reste consultable dans le back-office même si l'e-mail échoue.
                Log::error('Notification de contact non envoyée : '.$e->getMessage());
            }
        }

        return redirect()->route('contact')->with('success', 'Merci, votre message a bien été envoyé. Le centre de '.$message->site?->city.' vous répondra dès que possible.');
    }
}
