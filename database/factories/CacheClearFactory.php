<?php

namespace Database\Factories;

use App\Models\CacheClear;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CacheClear>
 */
class CacheClearFactory extends Factory
{
    protected $model = CacheClear::class;

    public function definition()
    {
        return [
            'user_id' => User::factory(),
            'fecha' => Carbon::now()->addDay(),
        ];
    }
}
