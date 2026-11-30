<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrganizationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_only_list_and_read_active_organization_memberships(): void
    {
        $user = User::factory()->create();
        $activeOrganization = $this->createOrganization('Active organization', 'active-organization');
        $inactiveMembership = $this->createOrganization('Inactive membership', 'inactive-membership');
        $unrelatedOrganization = $this->createOrganization('Unrelated organization', 'unrelated-organization');

        $user->organizations()->attach($activeOrganization, ['status' => 'active']);
        $user->organizations()->attach($inactiveMembership, ['status' => 'pending']);

        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/organizations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeOrganization->id);

        $this->getJson("/api/organizations/{$activeOrganization->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $activeOrganization->id);

        $this->getJson("/api/organizations/{$inactiveMembership->id}")->assertForbidden();
        $this->getJson("/api/organizations/{$unrelatedOrganization->id}")->assertForbidden();
    }

    public function test_super_admin_can_access_an_organization_without_membership(): void
    {
        $user = User::factory()->create();
        $organization = $this->createOrganization('Admin organization', 'admin-organization');
        $role = Role::create([
            'name' => 'Super Admin',
            'guard_name' => 'web',
            'team_id' => null,
        ]);
        $teamId = getPermissionsTeamId();
        setPermissionsTeamId(User::SUPER_ADMIN_TEAM_ID);

        try {
            $user->assignRole($role);
        } finally {
            setPermissionsTeamId($teamId);
        }

        $this->withToken($user->createToken('admin')->plainTextToken)
            ->getJson("/api/organizations/{$organization->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $organization->id);

        $this->assertNull(getPermissionsTeamId());
    }

    private function createOrganization(string $name, string $slug): Organization
    {
        return Organization::query()->create([
            'name' => $name,
            'slug' => $slug,
        ]);
    }
}
