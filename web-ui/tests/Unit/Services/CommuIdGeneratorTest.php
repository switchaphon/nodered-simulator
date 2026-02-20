<?php

namespace Tests\Unit\Services;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use App\Services\CommuIdGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommuIdGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private CommuIdGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = new CommuIdGenerator();
    }

    public function test_REQ_CID_001_format_NNN_MEASUREMENT_KEY(): void
    {
        $station = Station::factory()->create(['station_code' => 'station001']);
        $template = DeviceTemplate::factory()->create();

        $commuId = $this->generator->generate($station->id, $template->id);

        $this->assertMatchesRegularExpression('/^[A-Z0-9]+-\d{3}-[A-Z]+$/', $commuId);
    }

    public function test_REQ_CID_001_water_gate_generates_WATERGATE(): void
    {
        $template = DeviceTemplate::factory()->waterGate()->create();
        $this->assertEquals('WATERGATE', $this->generator->getMeasurementKey($template));
    }

    public function test_REQ_CID_001_water_pump_generates_WATERPUMP(): void
    {
        $template = DeviceTemplate::factory()->create();
        $this->assertEquals('WATERPUMP', $this->generator->getMeasurementKey($template));
    }

    public function test_REQ_CID_001_mobile_pump_generates_MOBILEPUMP(): void
    {
        $template = DeviceTemplate::factory()->mobilePump()->create();
        $this->assertEquals('MOBILEPUMP', $this->generator->getMeasurementKey($template));
    }

    public function test_REQ_CID_001_water_level_sensor_generates_WATERLEVEL(): void
    {
        $template = DeviceTemplate::factory()->waterLevel()->create();
        $this->assertEquals('WATERLEVEL', $this->generator->getMeasurementKey($template));
    }

    public function test_REQ_CID_001_rainfall_sensor_generates_RAINFALL(): void
    {
        $template = DeviceTemplate::factory()->rainfall()->create();
        $this->assertEquals('RAINFALL', $this->generator->getMeasurementKey($template));
    }

    public function test_REQ_CID_001_water_quality_sensor_generates_WATERQUALITY(): void
    {
        $template = DeviceTemplate::factory()->waterQuality()->create();
        $this->assertEquals('WATERQUALITY', $this->generator->getMeasurementKey($template));
    }

    public function test_REQ_CID_002_running_number_scoped_per_station(): void
    {
        $station1 = Station::factory()->create(['station_code' => 'station001']);
        $station2 = Station::factory()->create(['station_code' => 'station002']);
        $template = DeviceTemplate::factory()->create();

        $commuId1 = $this->generator->generate($station1->id, $template->id);
        Device::factory()->create([
            'station_id' => $station1->id,
            'device_template_id' => $template->id,
            'commu_id' => $commuId1,
        ]);

        $commuId2 = $this->generator->generate($station2->id, $template->id);

        $this->assertEquals('STATION001-001-WATERPUMP', $commuId1);
        $this->assertEquals('STATION002-001-WATERPUMP', $commuId2);
    }

    public function test_REQ_CID_002_running_number_scoped_per_measurement_key(): void
    {
        $station = Station::factory()->create(['station_code' => 'station001']);
        $pumpTemplate = DeviceTemplate::factory()->create();
        $gateTemplate = DeviceTemplate::factory()->waterGate()->create();

        $pumpId = $this->generator->generate($station->id, $pumpTemplate->id);
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $pumpTemplate->id,
            'commu_id' => $pumpId,
        ]);

        $gateId = $this->generator->generate($station->id, $gateTemplate->id);

        $this->assertEquals('STATION001-001-WATERPUMP', $pumpId);
        $this->assertEquals('STATION001-001-WATERGATE', $gateId);
    }

    public function test_REQ_CID_002_increments_from_highest_existing(): void
    {
        $station = Station::factory()->create(['station_code' => 'station001']);
        $template = DeviceTemplate::factory()->create();

        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => 'STATION001-001-WATERPUMP',
        ]);
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => 'STATION001-002-WATERPUMP',
        ]);

        $this->assertEquals('STATION001-003-WATERPUMP', $this->generator->generate($station->id, $template->id));
    }

    public function test_REQ_CID_002_gap_does_not_reuse_numbers(): void
    {
        $station = Station::factory()->create(['station_code' => 'station001']);
        $template = DeviceTemplate::factory()->create();

        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => 'STATION001-001-WATERPUMP',
        ]);
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => 'STATION001-003-WATERPUMP',
        ]);

        $this->assertEquals('STATION001-004-WATERPUMP', $this->generator->generate($station->id, $template->id));
    }

    public function test_REQ_CID_002_first_device_starts_at_001(): void
    {
        $station = Station::factory()->create(['station_code' => 'station001']);
        $template = DeviceTemplate::factory()->create();

        $this->assertEquals('STATION001-001-WATERPUMP', $this->generator->generate($station->id, $template->id));
    }

    public function test_REQ_CID_003_measurement_device_uses_type_field(): void
    {
        $template = DeviceTemplate::factory()->waterLevel()->create();
        $this->assertEquals('WATERLEVEL', $this->generator->getMeasurementKey($template));
    }

    public function test_REQ_CID_003_non_measurement_device_uses_measurement_field(): void
    {
        $template = DeviceTemplate::factory()->waterGate()->create();
        $this->assertEquals('WATERGATE', $this->generator->getMeasurementKey($template));
    }

    public function test_REQ_CID_003_underscores_removed(): void
    {
        $template = DeviceTemplate::factory()->create();
        $key = $this->generator->getMeasurementKey($template);

        $this->assertEquals('WATERPUMP', $key);
        $this->assertStringNotContainsString('_', $key);
    }

    public function test_REQ_CID_004_uppercase_enforced(): void
    {
        $template = DeviceTemplate::factory()->create([
            'config_json' => [
                'measurement' => 'water_pump',
                'version' => '1.0',
                'sensors' => [],
            ],
        ]);

        $this->assertEquals('WATERPUMP', $this->generator->getMeasurementKey($template));
    }

    public function test_REQ_CID_007_serial_number_is_commu_id(): void
    {
        $station = Station::factory()->create(['station_code' => 'station999']);
        $template = DeviceTemplate::factory()->create();

        $commuId = $this->generator->generate($station->id, $template->id);

        $this->assertEquals('STATION999-001-WATERPUMP', $commuId);
        $this->assertStringStartsWith(strtoupper($station->station_code), $commuId);
    }
}
