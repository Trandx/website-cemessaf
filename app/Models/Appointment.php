<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Demande de rendez-vous déposée par un visiteur. */
class Appointment extends Model
{
    use HasFactory;

    /** statut => [libellé, classe du badge, icône, libellé côté visiteur] */
    public const STATUSES = [
        'pending' => ['En attente', 'badge-warning', 'hourglass', 'Votre demande a bien été reçue et sera traitée prochainement.'],
        'confirmed' => ['Confirmé', 'badge-success', 'circle-check', 'Votre rendez-vous est confirmé.'],
        'refused' => ['Refusé', 'badge-danger', 'circle-x', 'Votre demande n’a pas pu être acceptée.'],
        'rescheduled' => ['Reporté', 'badge-info', 'calendar-clock', 'Une nouvelle date vous est proposée.'],
        'completed' => ['Terminé', '', 'check-check', 'Rendez-vous effectué.'],
        'cancelled' => ['Annulé', '', 'ban', 'Rendez-vous annulé.'],
    ];

    protected $fillable = [
        'reference', 'site_id', 'contact_profile_id', 'name', 'email', 'phone', 'reason', 'preferred_date', 'preferred_time',
        'message', 'status', 'scheduled_date', 'scheduled_time', 'handled_by', 'handled_at', 'ip_address',
    ];

    protected function casts(): array
    {
        return ['preferred_date' => 'date', 'scheduled_date' => 'date', 'handled_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Appointment $a) {
            $a->reference ??= self::newReference();
        });
    }

    /** Référence non devinable : RDV-AAMM-XXXXX (caractères sans ambiguïté). */
    public static function newReference(): string
    {
        do {
            $code = strtr(Str::upper(Str::random(5)), ['0' => '7', 'O' => 'P', '1' => '8', 'I' => 'J', 'L' => 'M']);
            $ref = 'RDV-'.now()->format('ym').'-'.$code;
        } while (self::query()->where('reference', $ref)->exists());

        return $ref;
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ContactProfile::class, 'contact_profile_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AppointmentActivity::class)->latest('id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'rescheduled']);
    }

    public function statusLabel(): string { return self::STATUSES[$this->status][0] ?? $this->status; }

    public function statusBadge(): string { return self::STATUSES[$this->status][1] ?? ''; }

    public function statusIcon(): string { return self::STATUSES[$this->status][2] ?? 'circle'; }

    public function visitorStatusText(): string { return self::STATUSES[$this->status][3] ?? ''; }

    /** Date retenue (confirmée/proposée) sinon souhaitée, au format lisible. */
    public function displayDate(): string
    {
        $date = $this->scheduled_date ?? $this->preferred_date;
        $time = $this->scheduled_time ?? $this->preferred_time;

        return $date->translatedFormat('l j F Y').' à '.str_replace(':', ' h ', $time);
    }
}
