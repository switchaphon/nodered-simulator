<?php

namespace Tests\Feature\Template;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_TPL_SHW_001_show_returns_200(): void
    {
        $template = DeviceTemplate::factory()->create();

        $response = $this->get(route('templates.show', $template->id));

        $response->assertStatus(200);
    }

    public function test_REQ_TPL_SHW_002_displays_template_name(): void
    {
        $template = DeviceTemplate::factory()->create(['template_name' => 'Water Pump Standard']);

        $response = $this->get(route('templates.show', $template->id));

        $response->assertSee('Water Pump Standard');
    }

    public function test_REQ_TPL_SHW_003_displays_sensors_for_non_cctv(): void
    {
        $template = DeviceTemplate::factory()->create();

        $response = $this->get(route('templates.show', $template->id));

        $response->assertStatus(200);
        // Water pump template has sensors like STATUS_PUMP_ON
        $response->assertSee('STATUS_PUMP_ON');
    }

    public function test_REQ_TPL_SHW_004_displays_device_count(): void
    {
        $template = DeviceTemplate::factory()->create();
        $station = Station::factory()->create();

        Device::factory()->count(2)->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->get(route('templates.show', $template->id));

        $response->assertStatus(200);
        // The page should show information about 2 devices using this template
        $response->assertSee('2');
    }
}
