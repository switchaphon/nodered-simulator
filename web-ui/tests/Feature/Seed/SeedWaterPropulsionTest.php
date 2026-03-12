<?php

namespace Tests\Feature\Seed;

use App\Models\DeviceTemplate;
use Database\Seeders\DeviceTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedWaterPropulsionTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_water_propulsion_template(): void
    {
        $this->seed(DeviceTemplateSeeder::class);

        $template = DeviceTemplate::where('template_id', 'WATER_PROPULSION_v1')->first();

        $this->assertNotNull($template, 'WATER_PROPULSION_v1 template should exist after seeding');
        $this->assertEquals('Water Propulsion v1', $template->template_name);
        $this->assertEquals('PROPULSION', $template->config_json['measurement']);
        $this->assertEquals('1.0', $template->config_json['version']);
    }

    public function test_water_propulsion_template_has_11_sensors(): void
    {
        $this->seed(DeviceTemplateSeeder::class);

        $template = DeviceTemplate::where('template_id', 'WATER_PROPULSION_v1')->first();
        $sensors = $template->config_json['sensors'];

        $this->assertCount(11, $sensors);

        // Same sensors as MOBILE_PUMP
        $expectedSensors = [
            'SENSOR_TEMP_WATER_COOLANT',
            'SENSOR_TEMP_ENGINE',
            'SENSOR_ENGINE_SPEED',
            'SENSOR_BATTERY_VOLTAGE',
            'SENSOR_FUEL_LEVEL',
            'SENSOR_OIL_PRESSURE',
            'STATUS_PUMP_ON',
            'SELECTOR',
            'TURN_OFF',
            'GPS_LATITUDE',
            'GPS_LONGITUDE',
        ];

        foreach ($expectedSensors as $sensor) {
            $this->assertArrayHasKey($sensor, $sensors, "Missing sensor: {$sensor}");
        }
    }

    public function test_water_propulsion_factory_state(): void
    {
        $template = DeviceTemplate::factory()->waterPropulsion()->create();

        $this->assertEquals('WATER_PROPULSION_v1', $template->template_id);
        $this->assertEquals('PROPULSION', $template->config_json['measurement']);
        $this->assertCount(11, $template->config_json['sensors']);
    }
}
