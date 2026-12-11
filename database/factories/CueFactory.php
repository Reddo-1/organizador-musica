<?php

namespace Database\Factories;

use App\Models\Song;
use Illuminate\Database\Eloquent\Factories\Factory;

class CueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'song_id' => Song::factory(),
            'hot_cue' => null,
            'type' => 'cue',
            'start' => fake()->randomFloat(3, 0, 300),
        ];
    }
}
