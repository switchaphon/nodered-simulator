<?php

namespace Tests\Unit\Models;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_has_many_devices(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $this->assertCount(1, $template->devices);
        $this->assertInstanceOf(Device::class, $template->devices->first());
    }

    public function test_config_json_cast_to_array(): void
    {
        $template = DeviceTemplate::factory()->create();
        $template->refresh();

        $this->assertIsArray($template->config_json);
        $this->assertArrayHasKey('measurement', $template->config_json);
    }

    public function test_get_config_attribute_merges_ids(): void
    {
        $template = DeviceTemplate::factory()->create([
            'template_id' => 'TEST_TEMPLATE_v1',
            'template_name' => 'Test Template',
        ]);

        $config = $template->config;

        $this->assertEquals('TEST_TEMPLATE_v1', $config['template_id']);
        $this->assertEquals('Test Template', $config['template_name']);
    }
}
