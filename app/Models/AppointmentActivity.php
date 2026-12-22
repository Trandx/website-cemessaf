<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Historique d'une demande : changements de statut, commentaires internes, e-mails envoyés. */
class AppointmentActivity extends Model
{
    protected $fillable = ['appointment_id', 'user_id', 'type', 'from_status', 'to_status', 'body', 'visible_to_visitor'];

    protected function casts(): array
    {
        return ['visible_to_visitor' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
