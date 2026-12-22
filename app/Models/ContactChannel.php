<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Canal de communication d'un profil. L'URL est générée selon la plateforme
 * à partir du numéro du profil ou d'un identifiant propre au canal.
 */
class ContactChannel extends Model
{
    use HasFactory;

    /** type => [libellé, icône Lucide, classe couleur, utilise un numéro ?, aide] */
    public const TYPES = [
        'phone' => ['Appel téléphonique', 'phone', 'ch-phone', true, 'Numéro du profil, ou autre numéro.'],
        'whatsapp' => ['WhatsApp', 'message-circle', 'ch-whatsapp', true, 'Numéro WhatsApp (international). Message prérempli possible.'],
        'telegram' => ['Telegram', 'send', 'ch-telegram', false, 'Nom d’utilisateur Telegram (sans @) ; ou numéro.'],
        'messenger' => ['Messenger', 'message-square', 'ch-messenger', false, 'Nom d’utilisateur ou identifiant de la page Facebook.'],
        'instagram' => ['Instagram', 'camera', 'ch-instagram', false, 'Nom du compte Instagram (sans @).'],
        'sms' => ['SMS', 'smartphone', 'ch-sms', true, 'Numéro de téléphone. Message prérempli possible.'],
        'email' => ['E-mail', 'mail', 'ch-email', false, 'Adresse électronique.'],
        'other' => ['Autre plateforme', 'link', 'ch-other', false, 'Renseignez l’URL complète (https://…).'],
    ];

    protected $fillable = ['contact_profile_id', 'type', 'label', 'value', 'url', 'prefilled_message', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ContactProfile::class, 'contact_profile_id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function displayLabel(): string
    {
        return $this->label ?: $this->typeLabel();
    }

    public function icon(): string
    {
        return self::TYPES[$this->type][1] ?? 'link';
    }

    public function colorClass(): string
    {
        return self::TYPES[$this->type][2] ?? 'ch-other';
    }

    private function digits(): ?string
    {
        if (filled($this->value) && preg_match('/^[\d\s+().-]{6,}$/', $this->value)) {
            $profile = new ContactProfile(['phone' => $this->value, 'country_code' => $this->profile?->country_code]);

            return $profile->internationalDigits();
        }

        return $this->profile?->internationalDigits();
    }

    /** Lien généré selon la plateforme ; $message remplace le message prérempli (contexte). */
    public function href(?string $message = null): ?string
    {
        if (filled($this->url) && preg_match('#^(https://|mailto:|tel:|sms:)#', $this->url)) {
            return $this->url;
        }
        $text = $message ?? $this->prefilled_message;
        $value = trim((string) $this->value);
        $handle = ltrim($value, '@');

        return match ($this->type) {
            'phone' => ($d = $this->digits()) ? 'tel:+'.$d : null,
            'whatsapp' => ($d = $this->digits()) ? 'https://wa.me/'.$d.($text ? '?text='.rawurlencode($text) : '') : null,
            'sms' => ($d = $this->digits()) ? 'sms:+'.$d.($text ? '?body='.rawurlencode($text) : '') : null,
            'telegram' => $handle !== '' && ! ctype_digit(str_replace(['+', ' '], '', $handle))
                ? 'https://t.me/'.$handle
                : (($d = $this->digits()) ? 'https://t.me/+'.$d : null),
            'messenger' => $handle !== '' ? 'https://m.me/'.$handle.($text ? '?text='.rawurlencode($text) : '') : null,
            'instagram' => $handle !== '' ? 'https://ig.me/m/'.$handle : null,
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? 'mailto:'.$value.($text ? '?body='.rawurlencode($text) : '') : null,
            default => null,
        };
    }

    /** Information affichée à côté du bouton (numéro, @compte…). */
    public function detail(): ?string
    {
        return match ($this->type) {
            'phone', 'whatsapp', 'sms' => filled($this->value) && preg_match('/\d/', $this->value) ? $this->value : $this->profile?->displayPhone(),
            'telegram', 'instagram' => filled($this->value) ? '@'.ltrim($this->value, '@') : null,
            default => $this->value,
        };
    }

    public function opensExternally(): bool
    {
        return ! in_array($this->type, ['phone', 'sms', 'email'], true);
    }
}
