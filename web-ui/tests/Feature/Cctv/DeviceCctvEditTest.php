<?php

namespace Tests\Feature\Cctv;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceCctvEditTest extends TestCase
{
    use RefreshDatabase;

    private function createCctvDevice(array $stationOverrides = [], array $deviceOverrides = []): Device
    {
        $station = Station::factory()->create(array_merge([
            'config_json' => [
                'area' => 10000,
                'runoff' => 0.3,
                'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05,
                'simulate_mode' => 1,
                'mqtt_targets' => ['dev-cluster', 'test-cluster'],
            ],
        ], $stationOverrides));
        $template = DeviceTemplate::factory()->cctv()->create();

        return Device::factory()->create(array_merge([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
        ], $deviceOverrides));
    }

    public function test_REQ_CCTV_014_edit_shows_cctv_fields(): void
    {
        $device = $this->createCctvDevice();

        $response = $this->get(route('devices.edit', $device->id));

        $response->assertStatus(200);
        $response->assertSee('snapshot_interval_minutes', false);
        // background_image removed from edit page
        $response->assertDontSee('background_image', false);
    }

    public function test_REQ_CCTV_015_edit_shows_ftp_chip_fields(): void
    {
        $device = $this->createCctvDevice();

        $response = $this->get(route('devices.edit', $device->id));

        $response->assertStatus(200);
        // Chips derived from mqtt_targets
        $response->assertSee('devftp', false);
        $response->assertSee('testftp', false);
        // FTP fields exist (per-chip)
        $response->assertSee('ftp_targets', false);
    }

    public function test_REQ_CCTV_016_edit_saves_cctv_overrides(): void
    {
        $device = $this->createCctvDevice();

        $response = $this->put(route('devices.update', $device->id), [
            'station_id' => $device->station_id,
            'device_template_id' => $device->device_template_id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
            'snapshot_interval_minutes' => 5,
        ]);

        $response->assertRedirect(route('devices.show', $device->id));

        $device->refresh();
        $this->assertEquals(5, $device->overrides_json['snapshot_interval_minutes']);
    }

    public function test_REQ_CCTV_017_edit_saves_ftp_via_chip_toggle(): void
    {
        $device = $this->createCctvDevice();

        $response = $this->put(route('devices.update', $device->id), [
            'station_id' => $device->station_id,
            'device_template_id' => $device->device_template_id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
            'snapshot_interval_minutes' => 1,
            'ftp_targets' => [
                ['host' => 'ftp.dev.com', 'port' => 21, 'username' => 'devftp', 'password' => 'pass1', 'passive_mode' => '1'],
                ['host' => 'ftp.test.com', 'port' => 2121, 'username' => 'testftp', 'password' => 'pass2', 'passive_mode' => '1'],
            ],
        ]);

        $response->assertRedirect(route('devices.show', $device->id));

        $device->refresh();
        $ftpTargets = $device->overrides_json['ftp_targets'] ?? [];
        $this->assertCount(2, $ftpTargets);
        $this->assertEquals('ftp.dev.com', $ftpTargets[0]['host']);
        $this->assertEquals('devftp', $ftpTargets[0]['username']);
        $this->assertEquals('ftp.test.com', $ftpTargets[1]['host']);
        $this->assertEquals(2121, $ftpTargets[1]['port']);
        $this->assertEquals('testftp', $ftpTargets[1]['username']);
    }

    public function test_REQ_CCTV_018_edit_dropdown_preselects_template(): void
    {
        // Create other templates first so CCTV template gets a non-zero index.
        // This reproduces the bug where filter() preserves keys, causing
        // Js::from() to produce a JS object instead of array — .find() fails.
        DeviceTemplate::factory()->create(['template_id' => 'WP_v1']);
        DeviceTemplate::factory()->waterGate()->create(['template_id' => 'WG_v1']);

        $device = $this->createCctvDevice();

        $response = $this->get(route('devices.edit', $device->id));

        $response->assertStatus(200);
        $response->assertSee("selected: '" . $device->device_template_id . "'", false);
        $response->assertSee('CCTV Snapshot v1', false);

        // Options must be a JS array ([...]), not an object ({...}).
        $content = $response->getContent();
        preg_match("/JSON\\.parse\\('(\\[|\\{)/", $content, $matches);
        $this->assertNotEmpty($matches);
        $this->assertEquals('[', $matches[1], 'Dropdown options JSON must start with [ (array), not { (object)');
    }

    public function test_REQ_CCTV_019_edit_clears_cctv_override_when_empty(): void
    {
        $device = $this->createCctvDevice([], [
            'overrides_json' => [
                'snapshot_interval_minutes' => 5,
            ],
        ]);

        $response = $this->put(route('devices.update', $device->id), [
            'station_id' => $device->station_id,
            'device_template_id' => $device->device_template_id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
            // Not sending snapshot_interval_minutes → should clear
        ]);

        $response->assertRedirect(route('devices.show', $device->id));

        $device->refresh();
        $this->assertArrayNotHasKey('snapshot_interval_minutes', $device->overrides_json);
    }

    public function test_REQ_CCTV_020_edit_shows_device_id_field(): void
    {
        $device = $this->createCctvDevice();

        $response = $this->get(route('devices.edit', $device->id));

        $response->assertStatus(200);
        $response->assertSee('device_id', false);
        $response->assertSee($device->device_id, false);
    }

    public function test_REQ_CCTV_021_edit_uuid_duplication_rejected(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->cctv()->create();
        $device1 = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
        ]);
        $device2 = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '002-CCTV',
        ]);

        $response = $this->put(route('devices.update', $device2->id), [
            'station_id' => $device2->station_id,
            'device_template_id' => $device2->device_template_id,
            'device_id' => $device1->device_id, // Duplicate!
            'commu_id' => $device2->commu_id,
            'device_name' => $device2->device_name,
        ]);

        $response->assertSessionHasErrors('device_id');
    }

    public function test_REQ_CCTV_022_edit_prefills_snapshot_from_template(): void
    {
        $device = $this->createCctvDevice();

        $response = $this->get(route('devices.edit', $device->id));

        $response->assertStatus(200);
        // Template default is 1 — should be in the input value, not just placeholder
        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/name="snapshot_interval_minutes"[^>]*value="1"/',
            $content,
            'snapshot_interval_minutes should be pre-filled with template default'
        );
    }

    public function test_REQ_CCTV_023_edit_prefills_ftp_from_existing_override(): void
    {
        $device = $this->createCctvDevice([], [
            'overrides_json' => [
                'ftp_targets' => [
                    ['host' => 'ftp.saved.com', 'port' => 2121, 'username' => 'devftp', 'password' => 'savedpass', 'remote_path' => '/', 'passive_mode' => true],
                ],
            ],
        ]);

        $response = $this->get(route('devices.edit', $device->id));

        $response->assertStatus(200);
        // Pre-filled FTP values from existing override
        $response->assertSee('ftp.saved.com', false);
        $response->assertSee('2121', false);
    }

    public function test_REQ_FTP_005_edit_prefills_from_ftp_defaults(): void
    {
        // No device override → form should pre-fill from template ftp_defaults
        $device = $this->createCctvDevice();

        $response = $this->get(route('devices.edit', $device->id));

        $response->assertStatus(200);
        $response->assertSee('${FTP_HOST}', false);
    }

    public function test_REQ_CCTV_024_edit_no_ftp_targets_clears_override(): void
    {
        $device = $this->createCctvDevice([], [
            'overrides_json' => [
                'ftp_targets' => [
                    ['host' => 'ftp.old.com', 'port' => 21, 'username' => 'devftp', 'password' => 'old', 'remote_path' => '/', 'passive_mode' => true],
                ],
            ],
        ]);

        // Submit without ftp_targets (no chips selected)
        $response = $this->put(route('devices.update', $device->id), [
            'station_id' => $device->station_id,
            'device_template_id' => $device->device_template_id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
            'snapshot_interval_minutes' => 1,
        ]);

        $response->assertRedirect(route('devices.show', $device->id));

        $device->refresh();
        $this->assertArrayNotHasKey('ftp_targets', $device->overrides_json);
    }

    public function test_REQ_CCTV_025_saving_one_ftp_target_preserves_other_overrides(): void
    {
        // Pre-set overrides for BOTH targets
        $device = $this->createCctvDevice([], [
            'overrides_json' => [
                'ftp_targets' => [
                    ['host' => 'ftp.dev.com', 'port' => 21, 'username' => 'devftp', 'password' => 'devpass', 'remote_path' => '/dev_cluster', 'passive_mode' => true],
                    ['host' => 'ftp.test.com', 'port' => 2121, 'username' => 'testftp', 'password' => 'testpass', 'remote_path' => '/test_cluster', 'passive_mode' => true],
                ],
            ],
        ]);

        // Submit only target 0 (devftp) with updated host — simulates single-chip form
        $response = $this->put(route('devices.update', $device->id), [
            'station_id' => $device->station_id,
            'device_template_id' => $device->device_template_id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
            'snapshot_interval_minutes' => 1,
            'ftp_targets' => [
                ['host' => 'ftp.new-dev.com', 'port' => 21, 'username' => 'devftp', 'password' => 'newpass', 'passive_mode' => '1'],
            ],
        ]);

        $response->assertRedirect(route('devices.show', $device->id));

        $device->refresh();
        $ftpTargets = $device->overrides_json['ftp_targets'] ?? [];

        // Both targets must be preserved
        $this->assertCount(2, $ftpTargets);

        // Target 0 (devftp) should be updated
        $devTarget = collect($ftpTargets)->firstWhere('username', 'devftp');
        $this->assertNotNull($devTarget);
        $this->assertEquals('ftp.new-dev.com', $devTarget['host']);

        // Target 1 (testftp) should be preserved from before
        $testTarget = collect($ftpTargets)->firstWhere('username', 'testftp');
        $this->assertNotNull($testTarget);
        $this->assertEquals('ftp.test.com', $testTarget['host']);
        $this->assertEquals(2121, $testTarget['port']);
    }

    public function test_REQ_CCTV_026_saving_first_ftp_override_keeps_only_that_target(): void
    {
        // Device with NO existing ftp overrides
        $device = $this->createCctvDevice();

        // Submit only devftp override
        $response = $this->put(route('devices.update', $device->id), [
            'station_id' => $device->station_id,
            'device_template_id' => $device->device_template_id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
            'snapshot_interval_minutes' => 1,
            'ftp_targets' => [
                ['host' => 'ftp.custom.com', 'port' => 21, 'username' => 'devftp', 'password' => 'pass', 'passive_mode' => '1'],
            ],
        ]);

        $response->assertRedirect(route('devices.show', $device->id));

        $device->refresh();
        $ftpTargets = $device->overrides_json['ftp_targets'] ?? [];

        // Only the submitted target should be saved (testftp uses default, not overridden)
        $this->assertCount(1, $ftpTargets);
        $this->assertEquals('devftp', $ftpTargets[0]['username']);
        $this->assertEquals('ftp.custom.com', $ftpTargets[0]['host']);
    }
}
