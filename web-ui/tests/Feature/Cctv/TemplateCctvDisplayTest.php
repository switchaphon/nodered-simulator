<?php

namespace Tests\Feature\Cctv;

use App\Models\DeviceTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplateCctvDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_CCTV_008_template_shows_config_section(): void
    {
        $template = DeviceTemplate::factory()->cctv()->create();

        $response = $this->get(route('templates.show', $template->id));

        $response->assertStatus(200);
        $response->assertSee('cctv_defaults.json', false);
        $response->assertSee('snapshot_interval_minutes', false);
        $response->assertSee('background_image', false);
    }

    public function test_REQ_CCTV_009_template_hides_sensors_table(): void
    {
        $template = DeviceTemplate::factory()->cctv()->create();

        $response = $this->get(route('templates.show', $template->id));

        $response->assertStatus(200);
        $response->assertDontSee('Sensor Key', false);
        $response->assertDontSee('No sensors configured in this template', false);
    }

    public function test_REQ_CCTV_010_template_shows_empty_ftp_default(): void
    {
        $template = DeviceTemplate::factory()->cctv()->create();

        $response = $this->get(route('templates.show', $template->id));

        $response->assertStatus(200);
        $response->assertSee('No FTP targets configured', false);
    }

    public function test_REQ_CCTV_011_non_cctv_template_shows_sensors(): void
    {
        $template = DeviceTemplate::factory()->create();

        $response = $this->get(route('templates.show', $template->id));

        $response->assertStatus(200);
        $response->assertSee('Sensor Key', false);
        $response->assertDontSee('cctv_defaults.json', false);
    }
}
