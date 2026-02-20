<?php

namespace Tests\Unit\Models;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StationTest extends TestCase
{
    use RefreshDatabase;

    public function test_station_has_many_devices(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $this->assertCount(1, $station->devices);
        $this->assertInstanceOf(Device::class, $station->devices->first());
    }

    public function test_config_json_cast_to_array(): void
    {
        $station = Station::factory()->create([
            'config_json' => ['area' => 15000, 'runoff' => 0.35],
        ]);

        $station->refresh();

        $this->assertIsArray($station->config_json);
        $this->assertEquals(15000, $station->config_json['area']);
        $this->assertEquals(0.35, $station->config_json['runoff']);
    }

    public function test_get_config_merges_devices(): void
    {
        $station = Station::factory()->create([
            'station_code' => 'station001',
            'station_name' => 'Test Station',
            'config_json' => ['area' => 10000],
        ]);
        $template = DeviceTemplate::factory()->create();

        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-WATERPUMP',
        ]);

        $station->load('devices.deviceTemplate');
        $config = $station->config;

        $this->assertEquals('station001', $config['station_code']);
        $this->assertEquals('Test Station', $config['station_name']);
        $this->assertEquals(10000, $config['area']);
        $this->assertArrayHasKey('devices', $config);
        $this->assertCount(1, $config['devices']);
    }
}
