<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactProfile;
use App\Models\SocialIntegration;
use App\Support\Permissions;
use Illuminate\View\View;

/** Paramètres organisés en 8 sections ; seules les sections autorisées sont proposées. */
class SettingsHubController extends Controller
{
    public function __invoke(): View
    {
        $u = auth()->user();
        $sections = [
            ['Informations générales', 'Nom, slogan, mentions, réseaux, référencement par défaut.', 'building', route('admin.settings.edit'), 'settings.manage'],
            ['Identité visuelle et logos', 'Logo principal, secondaire, fonds sombres, favicon.', 'image', route('admin.customization.edit').'#logos', 'theme.manage'],
            ['Personnalisation du thème', 'Couleurs, typographie, boutons, cartes, arrondis, aperçu en direct, versions.', 'palette', route('admin.customization.edit'), 'theme.manage'],
            ['Réseaux sociaux et intégrations API', SocialIntegration::query()->count().' intégration(s), clés API chiffrées, test et renouvellement.', 'plug', route('admin.integrations.index'), 'integrations.manage'],
            ['Profils de contact', ContactProfile::query()->count().' profil(s) ; canaux téléphone, WhatsApp, Telegram…', 'contact', route('admin.contacts.index'), 'contacts.manage'],
            ['Prise de rendez-vous', 'Moyens proposés, motifs, créneaux, message WhatsApp, e-mails aux visiteurs.', 'calendar-clock', route('admin.appointment-settings.edit'), 'settings.manage'],
            ['Notifications', 'Événements signalés, envoi par e-mail, destinataires supplémentaires.', 'bell', route('admin.notification-settings.edit'), 'settings.manage'],
            ['Sécurité et permissions', 'Matrice des droits par rôle, double authentification, journal.', 'shield-check', route('admin.permissions.edit'), 'permissions.manage'],
        ];

        return view('admin.settings.hub', [
            'sections' => array_map(fn ($s) => $s + [5 => $u->can($s[4])], $sections),
        ]);
    }
}
