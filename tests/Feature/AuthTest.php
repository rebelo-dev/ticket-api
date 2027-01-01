<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register()
    {
        $response = $this->postJson('/api/register', [
            'name'     => 'Test User',
            'email'    => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email', 'role'],
                'token',
            ]);

        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'role' => 'user']);
    }

    public function test_user_can_login_and_receive_token()
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/login', [
            'email'    => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email'],
                'token',
            ]);
    }

    public function test_login_fails_with_wrong_password()
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/login', [
            'email'    => $user->email,
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'Invalid credentials.']);
    }

    public function test_unauthenticated_user_cannot_access_tickets()
    {
        $response = $this->getJson('/api/tickets');

        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_user_can_logout_and_token_is_revoked()
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Logged out.']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_can_update_user_role()
    {
        $admin  = User::factory()->admin()->create();
        $user   = User::factory()->create();

        $response = $this->actingAs($admin, 'sanctum')->patchJson("/api/users/{$user->id}/role", [
            'role' => 'agent',
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'User role updated successfully.']);

        $this->assertDatabaseHas('users', [
            'id'   => $user->id,
            'role' => 'agent',
        ]);
    }

    public function test_user_cannot_update_roles()
    {
        $user       = User::factory()->create();
        $otherUser  = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/users/{$otherUser->id}/role", [
            'role' => 'admin',
        ]);

        $response->assertStatus(403);
    }

    public function test_logged_in_user_can_switch_account_with_valid_credentials_only()
    {
        $agent = User::factory()->agent()->create();
        $admin = User::factory()->admin()->create();
        $this->actingAs($agent);

        $this->post('/login', ['email' => $admin->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertAuthenticatedAs($agent);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/tickets');
        $this->assertAuthenticatedAs($admin);
        $this->get('/login')->assertRedirect('/');
    }
}
