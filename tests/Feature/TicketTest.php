<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_ticket()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/tickets', [
            'title' => 'My Ticket',
            'description' => 'Ticket description',
            'priority' => 'high',
            'category' => 'software',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'title' => 'My Ticket',
                'description' => 'Ticket description',
                'priority' => 'high',
                'category' => 'software',
                'status' => 'open',
                'user_id' => $user->id,
            ]);
    }

    public function test_user_can_only_see_own_tickets()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Ticket::factory()->create(['user_id' => $user->id]);
        Ticket::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/tickets');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_admin_can_see_all_tickets()
    {
        $admin = User::factory()->admin()->create();
        Ticket::factory()->count(3)->create();

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/tickets');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_agent_can_update_ticket_status_and_assignment()
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => 'open']);

        $response = $this->actingAs($agent, 'sanctum')->patchJson("/api/tickets/{$ticket->id}", [
            'status' => 'in_progress',
            'priority' => 'high',
            'assigned_to' => $agent->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'in_progress',
                'priority' => 'high',
                'assigned_to' => $agent->id,
            ]);
    }

    public function test_user_cannot_update_ticket()
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $user->id, 'status' => 'open']);

        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/tickets/{$ticket->id}", [
            'status' => 'closed',
        ]);

        $response->assertStatus(403);
    }

    public function test_tickets_can_be_filtered()
    {
        $admin = User::factory()->admin()->create();
        Ticket::factory()->create(['status' => 'open', 'priority' => 'high']);
        Ticket::factory()->create(['status' => 'closed', 'priority' => 'low']);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/tickets?status=open&priority=high');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
}
