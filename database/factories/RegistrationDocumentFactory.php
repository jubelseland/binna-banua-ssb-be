<?php

namespace Database\Factories;

use App\Models\PlayerRegistration;
use App\Models\RegistrationDocument;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistrationDocument>
 */
class RegistrationDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'player_registration_id' => PlayerRegistration::factory(),
            'document_type' => 'birth_certificate',
            'path' => 'private/player-registrations/document.pdf',
            'original_name' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'verification_status' => 'pending',
            'verification_notes' => null,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }
}
