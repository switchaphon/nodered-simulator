<?php

namespace Tests\Unit\Models;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceTest extends TestCase
{
    use RefreshDatabase;

    public function test_device_belongs_to_station(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $this->assertInstanceOf(Station::class, $device->station);
        $this->assertEquals($station->id, $device->station->id);
    }

    public function test_device_belongs_to_template(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $this->assertInstanceOf(DeviceTemplate::class, $device->deviceTemplate);
        $this->assertEquals($template->id, $device->deviceTemplate->id);
    }

    public function test_overrides_json_cast_to_array(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'overrides_json' => ['offline_sensors' => ['SENSOR_WATER_PH']],
        ]);

        $device->refresh();
        $this->assertIsArray($device->overrides_json);
        $this->assertEquals(['SENSOR_WATER_PH'], $device->overrides_json['offline_sensors']);
    }

    public function test_offline_sensors_accessor(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'overrides_json' => [
                'offline_sensors' => ['SENSOR_WATER_PH', 'SENSOR_WATER_O2'],
            ],
        ]);

        $this->assertEquals(['SENSOR_WATER_PH', 'SENSOR_WATER_O2'], $device->offline_sensors);
    }

    public function test_override_sensors_accessor(): void
    {
        $overrides = [
            'SENSOR_WATER_PH' => ['initial_value' => 8, 'min' => 1, 'max' => 12],
        ];
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'overrides_json' => [
                'override_sensors' => $overrides,
            ],
        ]);

        $this->assertEquals($overrides, $device->override_sensors);
    }
}
