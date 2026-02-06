<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DeviceFactory extends Factory
{
    protected $model = Device::class;

    public function definition(): array
    {
        return [
            'station_id' => Station::factory(),
            'device_template_id' => DeviceTemplate::factory(),
            'device_id' => (string) Str::uuid(),
            'commu_id' => '001-WATERPUMP',
            'device_name' => 'Water Pump 1',
            'is_offline' => false,
            'overrides_json' => null,
        ];
    }

    public function withOverrides(array $overrideSensors = [], array $offlineSensors = []): static
    {
        return $this->state(fn () => [
            'overrides_json' => [
                'override_sensors' => $overrideSensors,
                'offline_sensors' => $offlineSensors,
            ],
        ]);
    }
}
