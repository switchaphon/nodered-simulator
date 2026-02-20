<?php

namespace Tests\Feature\Seed;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedMergeTest extends TestCase
{
    use RefreshDatabase;

    private string $configPath;
    private ?string $backupPath = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configPath = base_path('../managed_config.json');

        // Back up existing file if present
        if (file_exists($this->configPath)) {
            $this->backupPath = $this->configPath . '.bak';
            copy($this->configPath, $this->backupPath);
        }
    }

    protected function tearDown(): void
    {
        // Restore original file
        if ($this->backupPath && file_exists($this->backupPath)) {
            rename($this->backupPath, $this->configPath);
        }

        parent::tearDown();
    }

    private function writeConfig(array $config): void
    {
        file_put_contents($this->configPath, json_encode($config, JSON_PRETTY_PRINT));
    }

    private function makeConfig(array $templates = [], array $stations = []): array
    {
        return [
            'meta' => ['version' => '1.0'],
            'device_templates' => $templates,
            'stations' => $stations,
        ];
    }

    private function makeTemplate(string $name, string $measurement, string $type = 'DEVICE'): array
    {
        return [
            'template_name' => $name,
            'measurement' => $measurement,
            'type' => $type,
            'version' => '1.0',
            'sensors' => [
                'STATUS_ON' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
            ],
        ];
    }

    private function makeStation(string $name, array $devices = []): array
    {
        return [
            'station_name' => $name,
            'area' => 10000,
            'runoff' => 0.3,
            'devices' => $devices,
        ];
    }

    private function makeDevice(string $template, string $commuId): array
    {
        return [
            'id' => fake()->uuid(),
            'template' => $template,
            'commu_id' => $commuId,
            'offline' => false,
        ];
    }

    // -------------------------------------------------------
    // Merge: skip existing stations
    // -------------------------------------------------------

    public function test_merge_skips_existing_stations(): void
    {
        // Pre-seed station in DB
        $template = DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v1']);
        Station::factory()->create(['station_code' => 'station001', 'station_name' => 'Original Name']);

        // Config has same station_id
        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP')],
            stations: ['station001' => $this->makeStation('Config Name')],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--merge' => true])
            ->assertExitCode(0);

        // Station count unchanged
        $this->assertEquals(1, Station::count());
        // Original name preserved (not overwritten by config)
        $this->assertEquals('Original Name', Station::where('station_code', 'station001')->first()->station_name);
    }

    // -------------------------------------------------------
    // Merge: create new stations with devices
    // -------------------------------------------------------

    public function test_merge_creates_new_stations_with_devices(): void
    {
        // Pre-seed existing station
        $template = DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v1']);
        Station::factory()->create(['station_code' => 'station001']);

        // Config has a NEW station with devices
        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP')],
            stations: [
                'station001' => $this->makeStation('Existing'),
                'station002' => $this->makeStation('New Station', [
                    $this->makeDevice('WATER_PUMP_v1', '001-WATERPUMP'),
                    $this->makeDevice('WATER_PUMP_v1', '002-WATERPUMP'),
                ]),
            ],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--merge' => true])
            ->assertExitCode(0);

        $this->assertEquals(2, Station::count());
        $newStation = Station::where('station_code', 'station002')->first();
        $this->assertNotNull($newStation);
        $this->assertEquals('New Station', $newStation->station_name);
        $this->assertEquals(2, $newStation->devices()->count());
    }

    // -------------------------------------------------------
    // Merge: skip existing templates, map to existing IDs
    // -------------------------------------------------------

    public function test_merge_skips_existing_templates(): void
    {
        // Pre-seed template
        DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v1']);

        $this->writeConfig($this->makeConfig(
            templates: [
                'WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP'),
                'WATER_GATE_v1' => $this->makeTemplate('Water Gate v1', 'WATER_GATE'),
            ],
            stations: [],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--merge' => true])
            ->assertExitCode(0);

        // 1 existing + 1 new = 2
        $this->assertEquals(2, DeviceTemplate::count());
        $this->assertNotNull(DeviceTemplate::where('template_id', 'WATER_PUMP_v1')->first());
        $this->assertNotNull(DeviceTemplate::where('template_id', 'WATER_GATE_v1')->first());
    }

    // -------------------------------------------------------
    // Merge: existing template maps correctly for new station devices
    // -------------------------------------------------------

    public function test_merge_maps_existing_template_to_new_devices(): void
    {
        $existingTemplate = DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v1']);

        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP')],
            stations: [
                'stationnew' => $this->makeStation('New Station', [
                    $this->makeDevice('WATER_PUMP_v1', '001-WATERPUMP'),
                ]),
            ],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--merge' => true])
            ->assertExitCode(0);

        $device = Device::first();
        $this->assertNotNull($device);
        // Device should reference the EXISTING template, not a duplicate
        $this->assertEquals($existingTemplate->id, $device->device_template_id);
    }

    // -------------------------------------------------------
    // Merge: does not delete existing data
    // -------------------------------------------------------

    public function test_merge_does_not_delete_existing_data(): void
    {
        $template = DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v1']);
        $station = Station::factory()->create(['station_code' => 'station001']);
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        // Config with completely different station
        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP')],
            stations: [
                'stationother' => $this->makeStation('Other Station', [
                    $this->makeDevice('WATER_PUMP_v1', '001-WATERPUMP'),
                ]),
            ],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--merge' => true])
            ->assertExitCode(0);

        // Original data still intact
        $this->assertEquals(1, DeviceTemplate::count());
        $this->assertEquals(2, Station::count());
        $this->assertNotNull(Station::where('station_code', 'station001')->first());
        // 1 original device + 1 new device
        $this->assertEquals(2, Device::count());
    }

    // -------------------------------------------------------
    // Merge: mixed scenario (stations 1-5 exist, config has 1-10)
    // -------------------------------------------------------

    public function test_merge_mixed_existing_and_new_stations(): void
    {
        $template = DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v1']);

        // Pre-seed 3 stations
        Station::factory()->create(['station_code' => 'station001']);
        Station::factory()->create(['station_code' => 'station002']);
        Station::factory()->create(['station_code' => 'station003']);

        // Config has 5 stations (3 existing + 2 new)
        $stations = [];
        for ($i = 1; $i <= 5; $i++) {
            $id = sprintf('station%03d', $i);
            $stations[$id] = $this->makeStation("Station $i", [
                $this->makeDevice('WATER_PUMP_v1', "001-WATERPUMP"),
            ]);
        }

        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP')],
            stations: $stations,
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--merge' => true])
            ->assertExitCode(0);

        // 3 existing + 2 new = 5
        $this->assertEquals(5, Station::count());
        // Only new stations got devices (existing ones were skipped entirely)
        $this->assertEquals(2, Device::count());
    }

    // -------------------------------------------------------
    // Merge: does not require --force flag
    // -------------------------------------------------------

    public function test_merge_does_not_require_force_flag(): void
    {
        $template = DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v1']);
        Station::factory()->create(['station_code' => 'station001']);

        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP')],
            stations: [
                'station002' => $this->makeStation('New Station'),
            ],
        ));

        // No --force, just --merge — should work without confirmation prompt
        $this->artisan('seed:from-files', ['--no-extract' => true, '--merge' => true])
            ->assertExitCode(0);

        $this->assertEquals(2, Station::count());
    }

    // -------------------------------------------------------
    // Merge: skips devices with duplicate device_id (UUID)
    // -------------------------------------------------------

    public function test_merge_skips_devices_with_duplicate_uuid(): void
    {
        $template = DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v1']);
        $station = Station::factory()->create(['station_code' => 'station001']);
        $existingDevice = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => 'shared-uuid-1234',
            'commu_id' => '001-WATERPUMP',
        ]);

        // Config has a NEW station but its device has the same UUID as existing device
        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP')],
            stations: [
                'stationnew' => $this->makeStation('New Station', [
                    ['id' => 'shared-uuid-1234', 'template' => 'WATER_PUMP_v1', 'commu_id' => '001-WATERPUMP', 'offline' => false],
                    ['id' => 'fresh-uuid-5678', 'template' => 'WATER_PUMP_v1', 'commu_id' => '002-WATERPUMP', 'offline' => false],
                ]),
            ],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--merge' => true])
            ->assertExitCode(0);

        // Station created, but only 1 new device (duplicate UUID skipped)
        $this->assertEquals(2, Station::count());
        $this->assertEquals(2, Device::count()); // 1 existing + 1 new (not 3)
        // Original device untouched
        $this->assertNotNull(Device::where('device_id', 'shared-uuid-1234')->first());
        // New device created
        $this->assertNotNull(Device::where('device_id', 'fresh-uuid-5678')->first());
    }

    // -------------------------------------------------------
    // Without merge: still wipes and re-seeds (backward compat)
    // -------------------------------------------------------

    // -------------------------------------------------------
    // Seed: enabled flag import
    // -------------------------------------------------------

    public function test_seed_imports_enabled_false_from_config(): void
    {
        DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v1']);

        $station = $this->makeStation('Disabled Station');
        $station['enabled'] = false;

        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP')],
            stations: ['stationdisabled' => $station],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--force' => true])
            ->assertExitCode(0);

        $imported = Station::where('station_code', 'stationdisabled')->first();
        $this->assertNotNull($imported);
        $this->assertFalse($imported->is_enabled);
    }

    public function test_seed_imports_enabled_true_from_config(): void
    {
        DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v1']);

        $station = $this->makeStation('Enabled Station');
        $station['enabled'] = true;

        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP')],
            stations: ['stationenabled' => $station],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--force' => true])
            ->assertExitCode(0);

        $imported = Station::where('station_code', 'stationenabled')->first();
        $this->assertNotNull($imported);
        $this->assertTrue($imported->is_enabled);
    }

    public function test_seed_defaults_to_enabled_when_key_missing(): void
    {
        DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v1']);

        // No 'enabled' key in station config (backward compat)
        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP')],
            stations: ['stationold' => $this->makeStation('Old Station')],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--force' => true])
            ->assertExitCode(0);

        $imported = Station::where('station_code', 'stationold')->first();
        $this->assertNotNull($imported);
        $this->assertTrue($imported->is_enabled);
    }

    // -------------------------------------------------------
    // Without merge: still wipes and re-seeds (backward compat)
    // -------------------------------------------------------

    public function test_without_merge_still_wipes_existing_data(): void
    {
        $template = DeviceTemplate::factory()->create(['template_id' => 'OLD_TEMPLATE']);
        Station::factory()->create(['station_code' => 'oldstation']);

        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => $this->makeTemplate('Water Pump v1', 'WATER_PUMP')],
            stations: [
                'stationnew' => $this->makeStation('New Station'),
            ],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--force' => true])
            ->assertExitCode(0);

        // Old data wiped, only new data exists
        $this->assertEquals(1, DeviceTemplate::count());
        $this->assertNull(DeviceTemplate::where('template_id', 'OLD_TEMPLATE')->first());
        $this->assertEquals(1, Station::count());
        $this->assertNull(Station::where('station_code', 'oldstation')->first());
        $this->assertNotNull(Station::where('station_code', 'stationnew')->first());
    }
}
