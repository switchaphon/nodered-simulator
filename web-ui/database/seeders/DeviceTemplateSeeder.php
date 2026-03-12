<?php

namespace Database\Seeders;

use App\Models\DeviceTemplate;
use Illuminate\Database\Seeder;

class DeviceTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'template_id' => 'WATER_PUMP_v1',
                'template_name' => 'Water Pump v1',
                'config_json' => [
                    'measurement' => 'WATER_PUMP',
                    'version' => '1.0',
                    'sensors' => [
                        'TIME_PUMP_ON' => ['initial_value' => 0, 'min' => 0, 'max' => 20],
                        'POWER_UNIT' => ['initial_value' => 0, 'min' => 0, 'max' => 20],
                        'SENSOR_WATER_FLOW_VOLUME' => ['initial_value' => 0, 'min' => 0, 'max' => 20],
                        'CALC_SENSOR_POWER' => ['initial_value' => 0, 'min' => 0, 'max' => 20],
                        'SENSOR_VIBRATION' => ['initial_value' => 0, 'min' => 2, 'max' => 12],
                        'SENSOR_CURRENT' => ['initial_value' => 0, 'min' => 20, 'max' => 190],
                        'SENSOR_POWER' => ['initial_value' => 0, 'min' => 20, 'max' => 85],
                        'SENSOR_TEMP_MAIN_BEARING' => ['initial_value' => 0, 'min' => 0, 'max' => 90],
                        'SENSOR_TEMP_SUPPORT_BEARING' => ['initial_value' => 0, 'min' => 0, 'max' => 90],
                        'SENSOR_TEMP_STATOR_WINDING_1' => ['initial_value' => 0, 'min' => 0, 'max' => 90],
                        'SENSOR_TEMP_STATOR_WINDING_2' => ['initial_value' => 0, 'min' => 0, 'max' => 90],
                        'SENSOR_TEMP_STATOR_WINDING_3' => ['initial_value' => 0, 'min' => 0, 'max' => 90],
                        'SENSOR_WATER_FLOW' => ['initial_value' => 0, 'min' => 0, 'max' => 10],
                        'SENSOR_VOLTAGE' => ['initial_value' => 0, 'min' => 220, 'max' => 380],
                        'TIME_MIN' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'TIME_HOUR' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'STATUS_PUMP_ON' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'SELECTOR' => ['initial_value' => 'ONLINE'],
                        'MODE' => ['initial_value' => 'NORMAL'],
                        'ERROR_LEAKAGE_CONNECTION_HOUSING' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_LEAKAGE_STATOR_HOUSING' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_LEAKAGE_OIL_HOUSING' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_TEMPERATURE' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_TEMP_MAIN_BEARING' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_TEMP_SUPPORT_BEARING' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_TEMP_STATOR_WINDING_1' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_TEMP_STATOR_WINDING_2' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_TEMP_STATOR_WINDING_3' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_LOW_LEVEL_WATER' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_HIGH_LEVEL_WATER' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_PHASE' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_OVERLOAD' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_EMERGENCY' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_EARTH_LEAKAGE' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_BUZZER' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_VIBRATION' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                    ],
                ],
            ],
            [
                'template_id' => 'WATER_GATE_v1',
                'template_name' => 'Water Gate v1',
                'config_json' => [
                    'measurement' => 'WATER_GATE',
                    'version' => '1.0',
                    'disable_abort' => 0,
                    'sensors' => [
                        'VELOCITY' => ['min' => 0, 'max' => 2.5],
                        'FLOW_RATE_CALCULATION' => ['initial_value' => 0, 'min' => 0, 'max' => 20],
                        'FLOW_VOLUME_CALCULATION' => ['initial_value' => 0, 'min' => 0, 'max' => 20],
                        'FLOW_RATE_IN_CALCULATION' => ['initial_value' => 0, 'min' => 0, 'max' => 20],
                        'FLOW_VOLUME_IN_CALCULATION' => ['initial_value' => 0, 'min' => 0, 'max' => 20],
                        'POWER_UNIT' => ['initial_value' => 0, 'min' => 0, 'max' => 20],
                        'TIME_GATE_OPEN' => ['initial_value' => 0, 'min' => 0, 'max' => 20],
                        'TIME_GATE_MOTOR_ON' => ['initial_value' => 0, 'min' => 0, 'max' => 20],
                        'SENSOR_CURRENT' => ['initial_value' => 0, 'min' => 20, 'max' => 190],
                        'SENSOR_VOLTAGE' => ['initial_value' => 0, 'min' => 220, 'max' => 380],
                        'STATUS_FULLY_OPEN' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'STATUS_FULLY_CLOSE' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'STATUS_GATE_ON' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'TIME_MIN' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'TIME_HOUR' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'SENSOR_DOOR_LEVEL' => ['initial_value' => 0, 'min' => 0, 'max' => 500],
                        'SELECTOR' => ['initial_value' => 'ONLINE', 'min' => 0, 'max' => 5],
                        'MODE' => ['initial_value' => 'NORMAL'],
                        'ERROR_OVER_FULLY_OPEN' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_EARTH_LEAKAGE' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_TORQUE' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_OVERLOAD' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'ERROR_EMERGENCY' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'GATE_WIDTH' => ['initial_value' => 2],
                        'GATE_HEIGHT' => ['initial_value' => 5],
                        'GATE_SILL_ELEVATION' => ['initial_value' => 0],
                    ],
                ],
            ],
            [
                'template_id' => 'MOBILE_PUMP_v1',
                'template_name' => 'Mobile Pump v1',
                'config_json' => [
                    'measurement' => 'MOBILE_PUMP',
                    'version' => '1.0',
                    'sensors' => [
                        'SENSOR_TEMP_WATER_COOLANT' => ['initial_value' => 55, 'min' => 0, 'max' => 85],
                        'SENSOR_TEMP_ENGINE' => ['initial_value' => 55, 'min' => 0, 'max' => 90],
                        'SENSOR_ENGINE_SPEED' => ['initial_value' => 1200, 'min' => 0, 'max' => 1800],
                        'SENSOR_BATTERY_VOLTAGE' => ['initial_value' => 24.5, 'min' => 0, 'max' => 25.5],
                        'SENSOR_FUEL_LEVEL' => ['initial_value' => 85, 'min' => 0, 'max' => 100],
                        'SENSOR_OIL_PRESSURE' => ['initial_value' => 108, 'min' => 0, 'max' => 110],
                        'STATUS_PUMP_ON' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'SELECTOR' => ['initial_value' => 'ONLINE', 'min' => 0, 'max' => 1],
                        'TURN_OFF' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'GPS_LATITUDE' => ['initial_value' => 15.222578, 'min' => 15.222, 'max' => 15.223],
                        'GPS_LONGITUDE' => ['initial_value' => 104.8557971, 'min' => 104.855, 'max' => 104.856],
                    ],
                ],
            ],
            [
                'template_id' => 'WATER_PROPULSION_v1',
                'template_name' => 'Water Propulsion v1',
                'config_json' => [
                    'measurement' => 'PROPULSION',
                    'version' => '1.0',
                    'sensors' => [
                        'SENSOR_TEMP_WATER_COOLANT' => ['initial_value' => 55, 'min' => 0, 'max' => 85],
                        'SENSOR_TEMP_ENGINE' => ['initial_value' => 55, 'min' => 0, 'max' => 90],
                        'SENSOR_ENGINE_SPEED' => ['initial_value' => 1200, 'min' => 0, 'max' => 1800],
                        'SENSOR_BATTERY_VOLTAGE' => ['initial_value' => 24.5, 'min' => 0, 'max' => 25.5],
                        'SENSOR_FUEL_LEVEL' => ['initial_value' => 85, 'min' => 0, 'max' => 100],
                        'SENSOR_OIL_PRESSURE' => ['initial_value' => 108, 'min' => 0, 'max' => 110],
                        'STATUS_PUMP_ON' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'SELECTOR' => ['initial_value' => 'ONLINE', 'min' => 0, 'max' => 1],
                        'TURN_OFF' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
                        'GPS_LATITUDE' => ['initial_value' => 15.222578, 'min' => 15.222, 'max' => 15.223],
                        'GPS_LONGITUDE' => ['initial_value' => 104.8557971, 'min' => 104.855, 'max' => 104.856],
                    ],
                ],
            ],
            [
                'template_id' => 'WATER_LEVEL_SENSOR_v1',
                'template_name' => 'Water Level Sensor v1',
                'config_json' => [
                    'measurement' => 'MEASUREMENT_DEVICE',
                    'type' => 'WATER_LEVEL',
                    'version' => '1.0',
                    'sensors' => [
                        'SENSOR_WATER_LEVEL' => ['position' => 'inside', 'min' => -1, 'max' => 1, 'rate_per_hour' => 0.2],
                    ],
                ],
            ],
            [
                'template_id' => 'RAINFALL_SENSOR_v1',
                'template_name' => 'Rainfall Sensor v1',
                'config_json' => [
                    'measurement' => 'MEASUREMENT_DEVICE',
                    'type' => 'RAINFALL',
                    'version' => '1.0',
                    'sensors' => [
                        'SENSOR_RAINFALL' => ['initial_value' => 0, 'min' => 0, 'max' => 100, 'rate_per_hour' => 0],
                    ],
                ],
            ],
            [
                'template_id' => 'WATER_QUALITY_SENSOR_v1',
                'template_name' => 'Water Quality Sensor v1',
                'config_json' => [
                    'measurement' => 'MEASUREMENT_DEVICE',
                    'type' => 'WATER_QUALITY',
                    'version' => '1.0',
                    'sensors' => [
                        'SENSOR_WATER_PH' => ['initial_value' => 0, 'min' => 0, 'max' => 100, 'rate_per_hour' => 0],
                        'SENSOR_WATER_O2' => ['initial_value' => 0, 'min' => 0, 'max' => 100, 'rate_per_hour' => 0],
                        'SENSOR_WATER_SALINITY' => ['initial_value' => 0, 'min' => 0, 'max' => 100, 'rate_per_hour' => 0],
                        'SENSOR_WATER_CONDUCTIVITY' => ['initial_value' => 0, 'min' => 0, 'max' => 100, 'rate_per_hour' => 0],
                        'SENSOR_WATER_TEMPERATURE' => ['initial_value' => 0, 'min' => 0, 'max' => 100, 'rate_per_hour' => 0],
                    ],
                ],
            ],
            [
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
            ],
        ];

        foreach ($templates as $template) {
            DeviceTemplate::updateOrCreate(
                ['template_id' => $template['template_id']],
                $template
            );
        }
    }
}
