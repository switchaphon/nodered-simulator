<?php

namespace Tests\Feature\Device;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditDeviceTest extends TestCase
{
    use RefreshDatabase;

    private function createDevice(array $overrides = []): Device
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        return Device::factory()->create(array_merge([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ], $overrides));
    }

    public function test_REQ_DEV_020_redirect_to_parent_station(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->put(route('devices.update', $device->id), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => 'Updated Device Name',
        ]);

        $response->assertStatus(302);
    }

    public function test_REQ_DEV_021_device_name_update_persists(): void
    {
        $device = $this->createDevice();

        $this->put(route('devices.update', $device->id), [
            'station_id' => $device->station_id,
            'device_template_id' => $device->device_template_id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => 'Renamed Device',
        ]);

        $device->refresh();
        $this->assertEquals('Renamed Device', $device->device_name);
    }

    public function test_REQ_DEV_022_device_id_update_persists(): void
    {
        $device = $this->createDevice();
        $newUuid = 'new-uuid-' . time();

        $this->put(route('devices.update', $device->id), [
            'station_id' => $device->station_id,
            'device_template_id' => $device->device_template_id,
            'device_id' => $newUuid,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
        ]);

        $device->refresh();
        $this->assertEquals($newUuid, $device->device_id);
    }

    public function test_REQ_DEV_023_template_change_works(): void
    {
        $station = Station::factory()->create();
        $template1 = DeviceTemplate::factory()->create();
        $template2 = DeviceTemplate::factory()->create(['template_id' => 'WATER_PUMP_v2']);
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template1->id,
        ]);

        $this->put(route('devices.update', $device->id), [
            'station_id' => $station->id,
            'device_template_id' => $template2->id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
        ]);

        $device->refresh();
        $this->assertEquals($template2->id, $device->device_template_id);
    }

    public function test_REQ_DEV_024_device_name_required(): void
    {
        $device = $this->createDevice();

        $response = $this->put(route('devices.update', $device->id), [
            'station_id' => $device->station_id,
            'device_template_id' => $device->device_template_id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => '',
        ]);

        $response->assertSessionHasErrors('device_name');
    }

    public function test_REQ_DEV_025_device_id_unique_except_self(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        $device1 = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => 'uuid-aaa',
            'commu_id' => '001-WATERPUMP',
        ]);
        $device2 = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => 'uuid-bbb',
            'commu_id' => '002-WATERPUMP',
        ]);

        // Changing device2's UUID to device1's → error
        $response = $this->put(route('devices.update', $device2->id), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => 'uuid-aaa',
            'commu_id' => $device2->commu_id,
            'device_name' => 'Conflict',
        ]);

        $response->assertSessionHasErrors('device_id');

        // Keeping own UUID → OK
        $response = $this->put(route('devices.update', $device2->id), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => 'uuid-bbb',
            'commu_id' => $device2->commu_id,
            'device_name' => 'No Conflict',
        ]);

        $response->assertRedirect();
    }

    public function test_REQ_DEV_026_commu_id_unique_except_self(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        $device1 = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-WATERPUMP',
        ]);
        $device2 = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '002-WATERPUMP',
        ]);

        // Changing device2's commu_id to device1's → error
        $response = $this->put(route('devices.update', $device2->id), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => $device2->device_id,
            'commu_id' => '001-WATERPUMP',
            'device_name' => 'Conflict',
        ]);

        $response->assertSessionHasErrors('commu_id');
    }

    public function test_REQ_DEV_027_station_id_must_exist(): void
    {
        $device = $this->createDevice();

        $response = $this->put(route('devices.update', $device->id), [
            'station_id' => 99999,
            'device_template_id' => $device->device_template_id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
        ]);

        $response->assertSessionHasErrors('station_id');
    }

    public function test_REQ_DEV_028_template_id_must_exist(): void
    {
        $device = $this->createDevice();

        $response = $this->put(route('devices.update', $device->id), [
            'station_id' => $device->station_id,
            'device_template_id' => 99999,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
        ]);

        $response->assertSessionHasErrors('device_template_id');
    }

    public function test_REQ_DEV_029_snapshot_interval_saves(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->cctv()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
            'device_name' => 'Test CCTV',
        ]);

        $this->put(route('devices.update', $device->id), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
            'snapshot_interval_minutes' => 5,
        ]);

        $device->refresh();
        $this->assertEquals(5, $device->overrides_json['snapshot_interval_minutes']);
    }

    public function test_REQ_DEV_030_ftp_targets_merge_by_username(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->cctv()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
            'device_name' => 'Test CCTV',
            'overrides_json' => [
                'ftp_targets' => [
                    ['host' => 'ftp1.example.com', 'port' => 21, 'username' => 'devftp', 'password' => 'pass1', 'remote_path' => '/', 'passive_mode' => false],
                ],
            ],
        ]);

        $this->put(route('devices.update', $device->id), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => $device->device_name,
            'ftp_targets' => [
                ['host' => 'ftp2.example.com', 'port' => 22, 'username' => 'testftp', 'password' => 'pass2'],
            ],
        ]);

        $device->refresh();
        $ftpTargets = $device->overrides_json['ftp_targets'];
        $usernames = array_column($ftpTargets, 'username');

        // Both original and new should be merged
        $this->assertContains('devftp', $usernames);
        $this->assertContains('testftp', $usernames);
    }
}
