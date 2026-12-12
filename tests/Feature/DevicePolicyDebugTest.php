<?php

declare(strict_types=1);

namespace LibreNMS\Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use LibreNMS\Tests\TestCase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * The device.debug permission grants the device Capture page and its debug actions.
 */
final class DevicePolicyDebugTest extends TestCase
{
    use RefreshDatabase;

    private Device $accessible;
    private Device $other;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('admin');
        Role::findOrCreate('user');
        Permission::findOrCreate('device.view');
        Permission::findOrCreate('device.viewAll');
        Permission::findOrCreate('device.debug');

        $this->accessible = Device::factory()->create();
        $this->other = Device::factory()->create();
    }

    public function testWithoutPermissionDebugIsDenied(): void
    {
        $user = $this->user('user');
        $user->devicesOwned()->attach($this->accessible->device_id);
        $gate = Gate::forUser($user);

        $this->assertFalse($gate->allows('debug', Device::class));
        $this->assertFalse($gate->allows('debug', $this->accessible));
    }

    public function testPermissionAllowsDebugOfAccessibleDevicesOnly(): void
    {
        $user = $this->user('user', 'device.debug');
        $user->devicesOwned()->attach($this->accessible->device_id);
        $gate = Gate::forUser($user);

        $this->assertTrue($gate->allows('debug', Device::class));
        $this->assertTrue($gate->allows('debug', $this->accessible));
        $this->assertFalse($gate->allows('debug', $this->other));
    }

    public function testPermissionWithViewAllAllowsDebugOfEveryDevice(): void
    {
        $user = $this->user(null, 'device.debug');
        $user->givePermissionTo('device.viewAll');

        $this->assertTrue(Gate::forUser($user)->allows('debug', $this->other));
    }

    private function user(?string $role = null, ?string $permission = null): User
    {
        $user = User::factory()->create(['enabled' => 1]);
        if ($role) {
            $user->assignRole($role);
        }
        if ($permission) {
            $user->givePermissionTo($permission);
        }

        return $user;
    }
}
