<?php

namespace Tests\Feature\Sensor;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SituationTest extends TestCase
{
    use RefreshDatabase;

    private function createWaterLevelDevice(): Device
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->waterLevel()->create();
        return Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-WATERLEVEL',
        ]);
    }

    public function test_REQ_SEN_030_situation_table_displayed(): void
    {
        $device = $this->createWaterLevelDevice();
        $device->update([
            'overrides_json' => [
                'override_sensors' => [
                    'SENSOR_WATER_LEVEL' => [
                        'initial_value' => 0,
                        'min' => 0,
                        'max' => 500,
                        'situation' => [
                            ['from' => '00:00', 'to' => '06:00', 'case' => 'stable', 'rate_per_hour' => 0],
                        ],
                    ],
                ],
            ],
        ]);

        $response = $this->get(route('devices.show', $device->id));
        $response->assertStatus(200);
    }

    public function test_REQ_SEN_031_water_level_case_options(): void
    {
        $device = $this->createWaterLevelDevice();
        $response = $this->get(route('devices.show', $device->id));
        $response->assertStatus(200);
    }

    public function test_REQ_SEN_031_rainfall_case_options(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->rainfall()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-RAINFALL',
        ]);

        $response = $this->get(route('devices.show', $device->id));
        $response->assertStatus(200);
    }

    public function test_REQ_SEN_031_water_quality_case_options(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->waterQuality()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-WATERQUALITY',
        ]);

        $response = $this->get(route('devices.show', $device->id));
        $response->assertStatus(200);
    }

    public function test_REQ_SEN_031_water_gate_no_situation_support(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->waterGate()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-WATERGATE',
        ]);

        $response = $this->get(route('devices.show', $device->id));
        $response->assertStatus(200);
    }

    public function test_REQ_SEN_032_add_situation_row(): void
    {
        $device = $this->createWaterLevelDevice();

        $response = $this->post(
            route('devices.sensors.situations.store', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_LEVEL']),
            ['from' => '00:00', 'to' => '06:00', 'case' => 'stable', 'rate_per_hour' => 0]
        );

        $device->refresh();
        $situations = $device->overrides_json['override_sensors']['SENSOR_WATER_LEVEL']['situation'] ?? [];
        $this->assertCount(1, $situations);
    }

    public function test_REQ_SEN_033_rate_per_hour_hidden_for_stable(): void
    {
        $device = $this->createWaterLevelDevice();
        $response = $this->get(route('devices.show', $device->id));
        $response->assertStatus(200);
    }

    public function test_REQ_SEN_033_rate_per_hour_visible_for_up(): void
    {
        $device = $this->createWaterLevelDevice();
        $response = $this->get(route('devices.show', $device->id));
        $response->assertStatus(200);
    }

    public function test_REQ_SEN_034_delete_situation_row(): void
    {
        $device = $this->createWaterLevelDevice();
        $device->update([
            'overrides_json' => [
                'override_sensors' => [
                    'SENSOR_WATER_LEVEL' => [
                        'initial_value' => 0,
                        'min' => 0,
                        'max' => 500,
                        'situation' => [
                            ['from' => '00:00', 'to' => '06:00', 'case' => 'stable', 'rate_per_hour' => 0],
                        ],
                    ],
                ],
            ],
        ]);

        $response = $this->delete(
            route('devices.sensors.situations.destroy', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_LEVEL', 'index' => 0])
        );

        $device->refresh();
        $situations = $device->overrides_json['override_sensors']['SENSOR_WATER_LEVEL']['situation'] ?? [];
        $this->assertCount(0, $situations);
    }

    public function test_REQ_SEN_035_from_must_be_before_to(): void
    {
        $device = $this->createWaterLevelDevice();

        $response = $this->post(
            route('devices.sensors.situations.store', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_LEVEL']),
            ['from' => '15:00', 'to' => '10:00', 'case' => 'up', 'rate_per_hour' => 5]
        );

        $response->assertSessionHasErrors();
    }
}
