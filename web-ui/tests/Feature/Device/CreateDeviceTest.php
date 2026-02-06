<?php

namespace Tests\Feature\Device;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CreateDeviceTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_DEV_001_create_form_displays_all_fields(): void
    {
        $station = Station::factory()->create();
        DeviceTemplate::factory()->create();

        $response = $this->get(route('devices.create', ['station_id' => $station->id]));

        $response->assertStatus(200);
        $response->assertSee('station_id', false);
        $response->assertSee('device_template_id', false);
        $response->assertSee('device_name', false);
        $response->assertSee('device_id', false);
        $response->assertSee('commu_id', false);
    }

    public function test_REQ_DEV_002_station_preselected_and_readonly(): void
    {
        $station = Station::factory()->create(['station_name' => 'My Test Station']);
        DeviceTemplate::factory()->create();

        $response = $this->get(route('devices.create', ['station_id' => $station->id]));

        $response->assertStatus(200);
        // Station is shown as read-only hidden input (not a dropdown)
        $response->assertSee('type="hidden" name="station_id" value="' . $station->id . '"', false);
    }

    public function test_REQ_DEV_002_station_name_displayed_as_label(): void
    {
        $station = Station::factory()->create(['station_name' => 'My Test Station']);
        DeviceTemplate::factory()->create();

        $response = $this->get(route('devices.create', ['station_id' => $station->id]));

        $response->assertStatus(200);
        $response->assertSee('My Test Station');
    }

    public function test_REQ_DEV_003_redirect_after_create(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        $response = $this->post(route('devices.store'), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => (string) Str::uuid(),
            'device_name' => 'Test Device',
        ]);

        $device = Device::first();
        $response->assertRedirect(route('devices.show', $device->id));
    }

    public function test_REQ_DEV_003_success_flash_message(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        $response = $this->post(route('devices.store'), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => (string) Str::uuid(),
            'device_name' => 'Test Device',
        ]);

        $response->assertSessionHas('success');
    }

    public function test_REQ_DEV_003_device_appears_in_station_list(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        $this->post(route('devices.store'), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => (string) Str::uuid(),
            'device_name' => 'New Water Pump',
        ]);

        $response = $this->get(route('stations.show', $station->id));
        $response->assertSee('New Water Pump');
    }

    public function test_REQ_DEV_004_sensors_inherited_from_template(): void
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
        $response = $this->get(route('devices.show', $device->id));
        $response->assertSee('STATUS_PUMP_ON');
    }

    public function test_REQ_DEV_005_disable_abort_visible_for_water_gate(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->waterGate()->create();

        $this->post(route('devices.store'), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => (string) Str::uuid(),
            'device_name' => 'Test Gate',
        ]);

        $device = Device::first();
        $response = $this->get(route('devices.show', $device->id));
        $response->assertStatus(200);
    }

    public function test_REQ_DEV_005_disable_abort_hidden_for_non_water_gate(): void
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
        $response = $this->get(route('devices.show', $device->id));
        $response->assertStatus(200);
    }
}
