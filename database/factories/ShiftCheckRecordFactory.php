<?php

namespace Database\Factories;

use App\Enums\CheckType;
use App\Enums\FaceVerificationStatus;
use App\Models\ShiftAssignment;
use App\Models\ShiftCheckRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShiftCheckRecord>
 */
class ShiftCheckRecordFactory extends Factory
{
    public function definition(): array
    {
        $shift = ShiftAssignment::factory()->create();

        return [
            'shift_id'          => $shift->id,
            'collaborator_id'   => $shift->collaborator_id,
            'type'              => CheckType::CheckIn,
            'checked_at'        => now(),
            'face_status'       => FaceVerificationStatus::Verified,
            'face_image_path'   => null,
            'confidence_score'  => fake()->randomFloat(3, 0.8, 1.0),
            'latitude'          => fake()->latitude(),
            'longitude'         => fake()->longitude(),
            'notes'             => null,
        ];
    }

    public function checkout(): static
    {
        return $this->state(fn (array $attributes) => ['type' => CheckType::CheckOut]);
    }
}
