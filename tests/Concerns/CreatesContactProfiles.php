<?php

namespace Tests\Concerns;

use App\Models\ContactProfile;

trait CreatesContactProfiles
{
    protected function contactProfile(array $attributes = [], bool $whatsapp = true): ContactProfile
    {
        $profile = ContactProfile::query()->create(array_merge([
            'name' => 'Centre de test', 'country_code' => '+237', 'phone' => '699 00 00 01',
            'is_active' => true, 'show_in_widget' => true, 'use_for_appointments' => true, 'sort_order' => 1,
        ], $attributes));
        $profile->channels()->create(['type' => 'phone', 'label' => 'Appeler', 'is_active' => true, 'sort_order' => 1]);
        $profile->channels()->create(['type' => 'whatsapp', 'label' => 'WhatsApp', 'is_active' => $whatsapp, 'sort_order' => 2, 'prefilled_message' => 'Bonjour']);

        return $profile->fresh();
    }
}
