<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_comment_on_own_ticket()
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/tickets/{$ticket->id}/comments", [
            'content' => 'My comment',
        ]);

        $response->assertStatus(201)
            ->assertJson(['content' => 'My comment', 'user_id' => $user->id, 'is_internal' => false]);
    }

    public function test_user_cannot_comment_on_other_users_ticket()
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(); // belongs to someone else

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/tickets/{$ticket->id}/comments", [
            'content' => 'Invalid comment',
        ]);

        $response->assertStatus(403);
    }

    public function test_user_can_see_agent_public_reply_but_not_internal_note()
    {
        $user = User::factory()->create();
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['user_id' => $user->id]);

        Comment::factory()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'content' => 'Public reply',
            'is_internal' => false,
        ]);
        Comment::factory()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'content' => 'Internal note',
            'is_internal' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson("/api/tickets/{$ticket->id}/comments");

        $response->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['content' => 'Public reply'])
            ->assertJsonMissing(['content' => 'Internal note']);
    }

    public function test_agent_can_see_internal_notes()
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create();
        Comment::factory()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'content' => 'Internal note',
            'is_internal' => true,
        ]);

        $response = $this->actingAs($agent, 'sanctum')->getJson("/api/tickets/{$ticket->id}/comments");

        $response->assertStatus(200)
            ->assertJsonFragment(['content' => 'Internal note']);
    }

    public function test_user_cannot_create_internal_note()
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/tickets/{$ticket->id}/comments", [
            'content' => 'Trying to be internal',
            'is_internal' => true,
        ]);

        $response->assertStatus(201)
            ->assertJson(['is_internal' => false]);
    }

    public function test_admin_can_delete_comment()
    {
        $admin = User::factory()->admin()->create();
        $comment = Comment::factory()->create();

        $response = $this->actingAs($admin, 'sanctum')->deleteJson("/api/comments/{$comment->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Deleted.']);
    }
}
