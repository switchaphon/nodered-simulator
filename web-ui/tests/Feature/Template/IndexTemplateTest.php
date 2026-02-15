<?php

namespace Tests\Feature\Template;

use App\Models\DeviceTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_TPL_IDX_001_index_returns_200(): void
    {
        $response = $this->get(route('templates.index'));

        $response->assertStatus(200);
    }

    public function test_REQ_TPL_IDX_002_displays_templates(): void
    {
        DeviceTemplate::factory()->create(['template_name' => 'Water Pump v1']);
        DeviceTemplate::factory()->waterGate()->create(['template_name' => 'Water Gate v1']);

        $response = $this->get(route('templates.index'));

        $response->assertSee('Water Pump v1');
        $response->assertSee('Water Gate v1');
    }

    public function test_REQ_TPL_IDX_003_search_filter(): void
    {
        DeviceTemplate::factory()->create(['template_name' => 'Water Pump v1', 'template_id' => 'water_pump_v1']);
        DeviceTemplate::factory()->waterGate()->create(['template_name' => 'Water Gate v1', 'template_id' => 'water_gate_v1']);

        $response = $this->get(route('templates.index', ['search' => 'Pump']));

        $response->assertSee('Water Pump v1');
        $response->assertDontSee('Water Gate v1');
    }

    public function test_REQ_TPL_IDX_004_measurement_filter(): void
    {
        DeviceTemplate::factory()->create(['template_name' => 'Pump Template']);
        DeviceTemplate::factory()->waterGate()->create(['template_name' => 'Gate Template']);

        $response = $this->get(route('templates.index', ['measurement' => 'WATER_PUMP']));

        $response->assertSee('Pump Template');
        $response->assertDontSee('Gate Template');
    }

    public function test_REQ_TPL_IDX_005_type_filter(): void
    {
        DeviceTemplate::factory()->waterLevel()->create(['template_name' => 'Level Sensor']);
        DeviceTemplate::factory()->rainfall()->create(['template_name' => 'Rain Sensor']);

        $response = $this->get(route('templates.index', ['type' => 'WATER_LEVEL']));

        $response->assertSee('Level Sensor');
        $response->assertDontSee('Rain Sensor');
    }

    public function test_REQ_TPL_IDX_006_empty_state(): void
    {
        $response = $this->get(route('templates.index'));

        $response->assertStatus(200);
    }
}
