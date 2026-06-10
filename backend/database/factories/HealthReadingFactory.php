<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\HealthReading;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory de leituras — usada por testes e seeders para gerar dados plausíveis.
 *
 * @extends Factory<HealthReading>
 */
final class HealthReadingFactory extends Factory
{
    protected $model = HealthReading::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'       => User::factory(),
            'sleep_hours'   => $this->faker->randomFloat(1, 5, 9),
            'glucose_mg_dl' => $this->faker->numberBetween(80, 130),
            'hrv_ms'        => $this->faker->numberBetween(25, 70),
            'recorded_at'   => now(),
        ];
    }
}
