<?php

namespace Database\Factories;

use App\Models\Station;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StationFactory extends Factory
{
    protected $model = Station::class;

    public function definition(): array
    {
        $code = $this->faker->unique()->numerify('station###');

        return [
            'station_id' => (string) Str::uuid(),
            'station_code' => $code,
            'station_name' => 'Station ' . strtoupper($code),
            'config_json' => [
                'area' => 10000,
                'runoff' => 0.3,
                'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05,
                'simulate_mode' => 1,
                'mqtt_targets' => ['dev-cluster'],
            ],
            'is_enabled' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_enabled' => false,
        ]);
    }
}
