<?php

namespace Tests\Feature\Sensor;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SensorOfflineTest extends TestCase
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

    public function test_REQ_SEN_020_toggle_offline_adds_to_array(): void
    {
        $device = $this->createDeviceWithSensor();

        $this->patch(
            route('devices.sensors.toggle-offline', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_PH'])
        );

        $device->refresh();
        $this->assertContains('SENSOR_WATER_PH', $device->overrides_json['offline_sensors'] ?? []);
    }

    public function test_REQ_SEN_021_toggle_online_removes_from_array(): void
    {
        $device = $this->createDeviceWithSensor();
        $device->update([
            'overrides_json' => [
                'offline_sensors' => ['SENSOR_WATER_PH'],
            ],
        ]);

        $this->patch(
            route('devices.sensors.toggle-offline', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_PH'])
        );

        $device->refresh();
        $this->assertNotContains('SENSOR_WATER_PH', $device->overrides_json['offline_sensors'] ?? []);
    }

    public function test_REQ_SEN_022_offline_preserves_overrides(): void
    {
        $device = $this->createDeviceWithSensor();
        $device->update([
            'overrides_json' => [
                'override_sensors' => [
                    'SENSOR_WATER_PH' => ['initial_value' => 8, 'min' => 2, 'max' => 12],
                ],
                'offline_sensors' => ['SENSOR_WATER_PH'],
            ],
        ]);

        $this->patch(
            route('devices.sensors.toggle-offline', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_PH'])
        );

        $device->refresh();
        $this->assertArrayHasKey('SENSOR_WATER_PH', $device->overrides_json['override_sensors'] ?? []);
    }

    public function test_REQ_SEN_022_back_online_shows_overridden_status(): void
    {
        $device = $this->createDeviceWithSensor();
        $device->update([
            'overrides_json' => [
                'override_sensors' => [
                    'SENSOR_WATER_PH' => ['initial_value' => 8, 'min' => 2, 'max' => 12],
                ],
                'offline_sensors' => ['SENSOR_WATER_PH'],
            ],
        ]);

        $this->patch(
            route('devices.sensors.toggle-offline', ['device' => $device->id, 'sensorKey' => 'SENSOR_WATER_PH'])
        );

        $response = $this->get(route('devices.show', $device->id));
        $response->assertSee('Overridden');
    }
}
