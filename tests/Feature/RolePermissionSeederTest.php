<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_team_roles_and_global_super_admin_access(): void
    {
        config()->set('authorization.super_admin', [
            'name' => 'Super Admin',
            'email' => null,
            'password' => null,
        ]);

        $organization = Organization::query()->create([
            'name' => 'Research Group',
            'slug' => 'research-group',
        ]);

        $this->seed(RolePermissionSeeder::class);

        try {
            setPermissionsTeamId($organization->id);
            $organizationAdmin = Role::findByName('Organization Admin', 'web');
            $member = Role::findByName('Member', 'web');

            $this->assertTrue($organizationAdmin->hasPermissionTo('documents.delete'));
            $this->assertTrue($member->hasPermissionTo('documents.view'));
            $this->assertFalse($member->hasPermissionTo('documents.delete'));

            setPermissionsTeamId(null);
            $superAdmin = User::factory()->create();
            setPermissionsTeamId(User::SUPER_ADMIN_TEAM_ID);
            $superAdmin->assignRole(Role::findByName('Super Admin', 'web'));

            setPermissionsTeamId($organization->id);
            $this->assertTrue($superAdmin->isSuperAdmin());
            $this->assertTrue(Gate::forUser($superAdmin)->allows('unlisted-ability'));
            $this->assertSame($organization->id, getPermissionsTeamId());
        } finally {
            setPermissionsTeamId(null);
        }
    }
}
