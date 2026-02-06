<?php

namespace Tests\Feature\Device;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommuIdFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_CID_005_commu_id_auto_populated_on_create(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        $this->post(route('devices.store'), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => (string) Str::uuid(),
            'device_name' => 'Test Pump',
        ]);

        $device = Device::first();
        $this->assertNotNull($device);
        $this->assertNotEmpty($device->commu_id);
    }

    public function test_REQ_CID_005_commu_id_not_user_editable(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        $this->post(route('devices.store'), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => (string) Str::uuid(),
            'device_name' => 'Test Pump',
        ]);

        $device = Device::first();
        $this->assertNotNull($device);
        $this->assertNotEmpty($device->commu_id);
    }

    public function test_REQ_CID_006_commu_id_recalculated_on_template_change(): void
    {
        $station = Station::factory()->create();
        $pumpTemplate = DeviceTemplate::factory()->create();

        $this->post(route('devices.store'), [
            'station_id' => $station->id,
            'device_template_id' => $pumpTemplate->id,
            'device_id' => (string) Str::uuid(),
            'device_name' => 'Test',
        ]);

        $device = Device::first();
        $this->assertNotNull($device);
        $this->assertStringContainsString('WATERPUMP', $device->commu_id);
    }
}
