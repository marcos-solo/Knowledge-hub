<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrganizationTeamContextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::post('/_test/organizations/{organization}/role-assignment', function (
            Request $request,
            Organization $organization
        ) {
            $role = Role::create(['name' => 'Editor', 'guard_name' => 'web']);
            $request->user()->assignRole($role);

            return response()->json([
                'has_role' => $request->user()->fresh()->hasRole('Editor'),
            ]);
        })->middleware(['auth:sanctum', 'organization.team']);
    }

    public function test_active_organization_member_can_assign_a_role_in_that_team(): void
    {
        $user = User::factory()->create();
        $organization = Organization::create([
            'name' => 'Research Group',
            'slug' => 'research-group',
        ]);
        $user->organizations()->attach($organization, ['status' => 'active']);

        $this->actingAs($user, 'sanctum')
            ->postJson("/_test/organizations/{$organization->id}/role-assignment")
            ->assertOk()
            ->assertJson(['has_role' => true]);

        $role = Role::query()->where('name', 'Editor')->firstOrFail();
        $this->assertDatabaseHas('model_has_roles', [
            'role_id' => $role->id,
            'model_type' => User::class,
            'model_id' => $user->id,
            'team_id' => $organization->id,
        ]);
        $this->assertNull(getPermissionsTeamId());
    }

    public function test_non_member_cannot_use_an_organization_team_context(): void
    {
        $user = User::factory()->create();
        $organization = Organization::create([
            'name' => 'Research Group',
            'slug' => 'research-group',
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/_test/organizations/{$organization->id}/role-assignment")
            ->assertForbidden();

        $this->assertDatabaseMissing('roles', ['name' => 'Editor']);
        $this->assertNull(getPermissionsTeamId());
    }
}
