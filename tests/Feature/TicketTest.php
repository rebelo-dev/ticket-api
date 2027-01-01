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

    public function test_ticket_must_be_assumed_before_in_progress()
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create();
        $this->actingAs($agent, 'sanctum');

        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'in_progress'])->assertStatus(422);

        $this->postJson("/api/tickets/{$ticket->id}/assume")
            ->assertStatus(200)
            ->assertJson(['assigned_to' => $agent->id, 'status' => 'open']);
        $this->assertDatabaseHas('ticket_assumptions', [
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'support_level' => 'l1',
        ]);

        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'in_progress', 'priority' => 'high'])
            ->assertStatus(200)
            ->assertJson(['status' => 'in_progress', 'priority' => 'high']);
    }

    public function test_agent_can_escalate_and_then_only_view_and_comment()
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => 'in_progress', 'assigned_to' => $agent->id]);
        $this->actingAs($agent, 'sanctum');

        $this->postJson("/api/tickets/{$ticket->id}/escalate")
            ->assertStatus(200)
            ->assertJson([
                'support_level' => 'l2',
                'assigned_to' => null,
                'escalated_by' => $agent->id,
                'status' => 'open',
            ]);

        $this->getJson("/api/tickets/{$ticket->id}")->assertStatus(200);
        $this->postJson("/api/tickets/{$ticket->id}/comments", ['content' => 'Note', 'is_internal' => true])->assertStatus(201);
        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'closed'])->assertStatus(403);
        $this->postJson("/api/tickets/{$ticket->id}/assume")->assertStatus(403);
        $this->postJson("/api/tickets/{$ticket->id}/escalate")->assertStatus(403);
    }

    public function test_agent_cannot_see_l2_tickets_escalated_by_others()
    {
        $agent = User::factory()->agent()->create();
        $hidden = Ticket::factory()->create(['support_level' => 'l2', 'title' => 'Hidden L2 ticket']);
        Ticket::factory()->create();

        $this->actingAs($agent)->get('/')->assertOk()->assertDontSee('Hidden L2 ticket');
        $this->get("/tickets/{$hidden->id}")->assertForbidden();

        $this->actingAs($agent, 'sanctum')->getJson('/api/tickets')->assertJsonCount(1, 'data');
        $this->getJson("/api/tickets/{$hidden->id}")->assertForbidden();
    }

    public function test_admin_can_assume_both_levels_but_not_escalate()
    {
        $admin = User::factory()->admin()->create();
        $l1 = Ticket::factory()->create();
        $l2 = Ticket::factory()->create(['support_level' => 'l2']);
        $this->actingAs($admin, 'sanctum');

        $this->postJson("/api/tickets/{$l1->id}/escalate")->assertForbidden();
        $this->postJson("/api/tickets/{$l1->id}/assume")->assertOk();
        $this->postJson("/api/tickets/{$l2->id}/assume")->assertOk();
        $this->getJson('/api/tickets?assigned_to=me')->assertJsonCount(2, 'data');
        $this->getJson('/api/tickets?support_level=l2')->assertJsonCount(1, 'data');
    }

    public function test_closed_ticket_cannot_be_assumed()
    {
        $ticket = Ticket::factory()->create(['status' => 'closed']);

        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/assume")
            ->assertForbidden();
    }

    public function test_closed_ticket_cannot_be_escalated()
    {
        $ticket = Ticket::factory()->create(['status' => 'closed']);

        $this->actingAs(User::factory()->agent()->create(), 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/escalate")
            ->assertForbidden();

        $this->assertSame('closed', $ticket->fresh()->status);
    }

    public function test_requester_email_is_hidden_from_guests()
    {
        $ticket = Ticket::factory()->create();

        $this->get('/')->assertOk()->assertDontSee($ticket->user->email);
        $this->get("/tickets/{$ticket->id}")->assertOk()->assertDontSee($ticket->user->email);
        $this->actingAs($ticket->user)->get("/tickets/{$ticket->id}")->assertSee($ticket->user->email);
    }

    public function test_user_cannot_assume_or_escalate()
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user, 'sanctum');

        $this->postJson("/api/tickets/{$ticket->id}/assume")->assertForbidden();
        $this->postJson("/api/tickets/{$ticket->id}/escalate")->assertForbidden();
    }

    public function test_board_shows_all_tickets_or_only_assumed_ones()
    {
        $admin = User::factory()->admin()->create();
        Ticket::factory()->create(['title' => 'Assumed ticket', 'assigned_to' => $admin->id]);
        Ticket::factory()->create(['title' => 'Free ticket']);
        $this->actingAs($admin);

        $this->get('/')->assertSee('Assumed ticket')->assertSee('Free ticket');
        $this->get('/?assigned_to=me')->assertSee('Assumed ticket')->assertDontSee('Free ticket');
        $this->get('/?support_level=')->assertSee('Free ticket');
        $this->get('/?support_level=l2')->assertDontSee('Free ticket');
    }

    public function test_staff_can_list_tickets_available_to_assume()
    {
        $agent = User::factory()->agent()->create();
        $admin = User::factory()->admin()->create();
        Ticket::factory()->create(['title' => 'Free L1']);
        Ticket::factory()->create(['title' => 'Free L2', 'support_level' => 'l2', 'escalated_by' => $agent->id]);
        Ticket::factory()->create(['title' => 'Taken ticket', 'assigned_to' => $admin->id]);
        Ticket::factory()->create(['title' => 'Closed ticket', 'status' => 'closed']);
        $url = '/?assigned_to=unassigned';

        $this->actingAs($agent)->get($url)->assertSee('Free L1')
            ->assertDontSee('Free L2')->assertDontSee('Taken ticket')->assertDontSee('Closed ticket');
        $this->actingAs($admin)->get($url)->assertSee('Free L1')->assertSee('Free L2')
            ->assertDontSee('Taken ticket')->assertDontSee('Closed ticket');

        $api = '/api/tickets?assigned_to=unassigned';
        $this->actingAs($agent, 'sanctum')->getJson($api)->assertJsonCount(1, 'data');
        $this->actingAs($admin, 'sanctum')->getJson($api)->assertJsonCount(2, 'data');
    }

    public function test_ticket_page_shows_actions_by_role()
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create();
        $assume = route('tickets.assume', $ticket);
        $escalate = route('tickets.escalate', $ticket);
        $history = __('Assumption history');

        $this->get("/tickets/{$ticket->id}")->assertOk()->assertDontSee($assume)->assertDontSee($history);
        $this->actingAs($ticket->user)->get("/tickets/{$ticket->id}")->assertOk()->assertDontSee($assume)->assertDontSee($history);

        $this->actingAs($agent)->get("/tickets/{$ticket->id}")->assertOk()->assertSee($assume)->assertSee($escalate)->assertSee($history);
        $this->post($assume)->assertRedirect();
        $this->get("/tickets/{$ticket->id}")->assertDontSee($assume)->assertSee($escalate);

        $this->post($escalate)->assertRedirect();
        $this->get("/tickets/{$ticket->id}")->assertOk()->assertDontSee($escalate)->assertDontSee('name="status"', false);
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
