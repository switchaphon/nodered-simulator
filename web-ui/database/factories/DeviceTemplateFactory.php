<?php

namespace Database\Factories;

use App\Models\DeviceTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeviceTemplateFactory extends Factory
{
    protected $model = DeviceTemplate::class;

    public function definition(): array
    {
        return [
            'template_id' => 'WATER_PUMP_v1',
            'template_name' => 'Water Pump v1',
            'config_json' => [
                'measurement' => 'WATER_PUMP',
                'version' => '1.0',
                'sensors' => [
                    'STATUS_PUMP_ON' => [
                        'initial_value' => 0,
                        'min' => 0,
                        'max' => 1,
                    ],
                ],
            ],
        ];
    }

    public function waterGate(): static
    {
        return $this->state(fn () => [
            'template_id' => 'WATER_GATE_v1',
            'template_name' => 'Water Gate v1',
            'config_json' => [
                'measurement' => 'WATER_GATE',
                'version' => '1.0',
                'disable_abort' => 0,
                'sensors' => [
                    'SENSOR_DOOR_LEVEL' => [
                        'initial_value' => 0,
                        'min' => 0,
                        'max' => 500,
                    ],
                ],
            ],
        ]);
    }

    public function waterLevel(): static
    {
        return $this->state(fn () => [
            'template_id' => 'WATER_LEVEL_SENSOR_v1',
            'template_name' => 'Water Level Sensor v1',
            'config_json' => [
                'measurement' => 'MEASUREMENT_DEVICE',
                'type' => 'WATER_LEVEL',
                'version' => '1.0',
                'sensors' => [
                    'SENSOR_WATER_LEVEL' => [
                        'initial_value' => 0,
                        'min' => 0,
                        'max' => 500,
                    ],
                ],
            ],
        ]);
    }

    public function rainfall(): static
    {
        return $this->state(fn () => [
            'template_id' => 'RAINFALL_SENSOR_v1',
            'template_name' => 'Rainfall Sensor v1',
            'config_json' => [
                'measurement' => 'MEASUREMENT_DEVICE',
                'type' => 'RAINFALL',
                'version' => '1.0',
                'sensors' => [
                    'SENSOR_RAINFALL' => [
                        'initial_value' => 0,
                        'min' => 0,
                        'max' => 100,
                    ],
                ],
            ],
        ]);
    }

    public function waterQuality(): static
    {
        return $this->state(fn () => [
            'template_id' => 'WATER_QUALITY_SENSOR_v1',
            'template_name' => 'Water Quality Sensor v1',
            'config_json' => [
                'measurement' => 'MEASUREMENT_DEVICE',
                'type' => 'WATER_QUALITY',
                'version' => '1.0',
                'sensors' => [
                    'SENSOR_PH' => ['initial_value' => 7, 'min' => 0, 'max' => 14],
                    'SENSOR_DO' => ['initial_value' => 6, 'min' => 0, 'max' => 20],
                ],
            ],
        ]);
    }

    public function mobilePump(): static
    {
        return $this->state(fn () => [
            'template_id' => 'MOBILE_PUMP_v1',
            'template_name' => 'Mobile Pump v1',
            'config_json' => [
                'measurement' => 'MOBILE_PUMP',
                'version' => '1.0',
                'sensors' => [
                    'STATUS_PUMP_ON' => [
                        'initial_value' => 0,
                        'min' => 0,
                        'max' => 1,
                    ],
                ],
            ],
        ]);
    }

    public function cctv(): static
    {
        return $this->state(fn () => [
            'template_id' => 'CCTV_v1',
            'template_name' => 'CCTV Snapshot v1',
            'config_json' => [
                'measurement' => 'CCTV',
                'version' => '1.0',
                'sensors' => [],
                'snapshot_interval_minutes' => 1,
                'ftp_defaults' => [
                    'host' => '${FTP_HOST}',
                    'port' => '${FTP_PORT}',
                    'password' => '${FTP_PASSWORD}',
                    'remote_path' => '/',
                    'passive_mode' => true,
                ],
                'background_image' => 'default',
            ],
        ]);
    }
}
