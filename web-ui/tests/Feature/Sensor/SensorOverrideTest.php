<?php

namespace Tests\Feature\Sensor;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SensorOverrideTest extends TestCase
{
    use RefreshDatabase;

    private function createDeviceWithSensor(): Device
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->waterQuality()->create();
        return Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-WATERQUALITY',
        ]);
    }

    public function test_REQ_SEN_011_save_override_stores_in_overrides_json(): void
    {
        $device = $this->createDeviceWithSensor();

        $response = $this->put(
            route('devices.sensors.update', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_PH']),
            ['initial_value' => 8, 'min' => 2, 'max' => 12]
        );

        $device->refresh();
        $this->assertEquals(8, $device->overrides_json['override_sensors']['SENSOR_WATER_PH']['initial_value'] ?? null);
    }

    public function test_REQ_SEN_011_override_changes_status_to_overridden(): void
    {
        $device = $this->createDeviceWithSensor();

        $this->put(
            route('devices.sensors.update', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_PH']),
            ['initial_value' => 8, 'min' => 2, 'max' => 12]
        );

        $response = $this->get(route('devices.show', $device->id));
        $response->assertSee('Overridden');
    }

    public function test_REQ_SEN_012_reset_removes_override_from_json(): void
    {
        $device = $this->createDeviceWithSensor();
        $device->update([
            'overrides_json' => [
                'override_sensors' => [
                    'SENSOR_WATER_PH' => ['initial_value' => 8, 'min' => 2, 'max' => 12],
                ],
            ],
        ]);

        $this->delete(
            route('devices.sensors.reset', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_PH'])
        );

        $device->refresh();
        $this->assertArrayNotHasKey('SENSOR_WATER_PH', $device->overrides_json['override_sensors'] ?? []);
    }

    public function test_REQ_SEN_012_reset_reverts_to_template_defaults(): void
    {
        $device = $this->createDeviceWithSensor();
        $device->update([
            'overrides_json' => [
                'override_sensors' => [
                    'SENSOR_WATER_PH' => ['initial_value' => 8, 'min' => 2, 'max' => 12],
                ],
            ],
        ]);

        $this->delete(
            route('devices.sensors.reset', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_PH'])
        );

        $response = $this->get(route('devices.show', $device->id));
        $response->assertSee('Default');
    }

    public function test_REQ_SEN_013_custom_values_different_from_template(): void
    {
        $device = $this->createDeviceWithSensor();

        $this->put(
            route('devices.sensors.update', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_PH']),
            ['initial_value' => 7, 'min' => -10, 'max' => 200]
        );

        $device->refresh();
        $override = $device->overrides_json['override_sensors']['SENSOR_WATER_PH'] ?? null;
        $this->assertNotNull($override);
        $this->assertEquals(-10, $override['min'] ?? null);
        $this->assertEquals(200, $override['max'] ?? null);
    }

    public function test_REQ_SEN_010_validation_min_lte_initial(): void
    {
        $device = $this->createDeviceWithSensor();

        $response = $this->put(
            route('devices.sensors.update', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_PH']),
            ['initial_value' => 5, 'min' => 10, 'max' => 14]
        );

        $response->assertSessionHasErrors();
    }

    public function test_REQ_SEN_010_validation_max_gte_initial(): void
    {
        $device = $this->createDeviceWithSensor();

        $response = $this->put(
            route('devices.sensors.update', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_PH']),
            ['initial_value' => 10, 'min' => 0, 'max' => 5]
        );

        $response->assertSessionHasErrors();
    }
}
