<?php

namespace Database\Factories;

use App\Models\Criteria;
use App\Models\CriteriaGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Criteria>
 */
class CriteriaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'texto' => fake()->sentence(8),
            'puntuacion' => 0,
            'orden' => Str::uuid7(),
            'seleccionado' => false,
            'criteria_group_id' => CriteriaGroup::factory(),
        ];
    }
}
