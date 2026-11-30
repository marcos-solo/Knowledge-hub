<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_user_and_bearer_token_without_assigning_roles_or_organizations(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New User',
            'email' => 'New.User@example.com',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
            'device_name' => 'Test browser',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email'],
                'token',
            ])
            ->assertJsonPath('user.email', 'new.user@example.com')
            ->assertJsonMissingPath('user.password');

        $user = User::query()->where('email', 'new.user@example.com')->firstOrFail();
        $this->assertSame(1, $user->tokens()->count());
        $this->assertSame(0, $user->organizations()->count());
        $this->assertSame(0, $user->roles()->count());
    }

    public function test_login_issues_a_token_and_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'person@example.com',
            'password' => 'correct-password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'PERSON@example.com',
            'password' => 'correct-password',
            'device_name' => 'Phone',
        ])->assertOk()
            ->assertJsonStructure(['user' => ['id', 'email'], 'token']);

        $this->postJson('/api/login', [
            'email' => 'person@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJson(['message' => 'Invalid credentials.']);
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = User::factory()->create();
        $currentToken = $user->createToken('current')->plainTextToken;
        $user->createToken('other');

        $this->withToken($currentToken)
            ->postJson('/api/logout')
            ->assertNoContent();

        $this->assertSame(1, $user->tokens()->count());
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'other',
        ]);
    }

    public function test_users_can_list_and_revoke_only_their_own_tokens(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('active')->plainTextToken;
        $otherUserToken = User::factory()->create()->createToken('private')->accessToken;

        $this->withToken($token)
            ->getJson('/api/tokens')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'active')
            ->assertJsonMissing(['token' => $otherUserToken->token]);

        $this->deleteJson('/api/tokens/'.$otherUserToken->id)->assertNotFound();

        $this->deleteJson('/api/tokens/'.$user->tokens()->firstOrFail()->id)
            ->assertNoContent();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_token_revocation_endpoint_can_revoke_all_tokens(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('current')->plainTextToken;
        $user->createToken('another');

        $this->withToken($token)
            ->deleteJson('/api/tokens')
            ->assertNoContent();

        $this->assertSame(0, $user->tokens()->count());
    }
}
