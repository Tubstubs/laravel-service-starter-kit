<?php

namespace Database\Factories;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Made-up audit trail entries for tests and local data. Only the required columns are filled.
 *
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event' => AuditEvent::Created,
            'auditable_type' => (new User)->getMorphClass(),
            'auditable_id' => fake()->numberBetween(1, 5),
        ];
    }
}
