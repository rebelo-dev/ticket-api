<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $agent = User::create([
            'name' => 'Support Agent',
            'email' => 'agent@test.com',
            'password' => Hash::make('password'),
            'role' => 'agent',
        ]);

        $user = User::create([
            'name' => 'Joana Cliente',
            'email' => 'user@test.com',
            'password' => Hash::make('password'),
            'role' => 'user',
        ]);

        $user2 = User::create([
            'name' => 'Marco Silva',
            'email' => 'marco@test.com',
            'password' => Hash::make('password'),
            'role' => 'user',
        ]);

        $tickets = [
            [
                'title' => 'Cannot access SharePoint team site',
                'description' => 'I get an "Access denied" error when opening the Finance SharePoint site. I need access to upload invoices.',
                'status' => 'in_progress',
                'priority' => 'high',
                'category' => 'account',
                'user_id' => $user->id,
                'assigned_to' => $agent->id,
            ],
            [
                'title' => 'VPN connects but internal apps do not load',
                'description' => 'When I connect to VPN from home, the connection succeeds but I cannot open internal web apps.',
                'status' => 'open',
                'priority' => 'medium',
                'category' => 'network',
                'support_level' => 'l2',
                'user_id' => $user->id,
                'assigned_to' => null,
                'escalated_by' => $agent->id,
            ],
            [
                'title' => 'Password reset request',
                'description' => 'I forgot my email password and I am locked out of my account.',
                'status' => 'closed',
                'priority' => 'high',
                'category' => 'account',
                'user_id' => $user2->id,
                'assigned_to' => $agent->id,
            ],
            [
                'title' => 'Laptop running very slow after update',
                'description' => 'After the last Windows update my laptop takes 10 minutes to boot and apps freeze often.',
                'status' => 'open',
                'priority' => 'low',
                'category' => 'hardware',
                'user_id' => $user2->id,
                'assigned_to' => null,
            ],
            [
                'title' => 'Outlook not syncing emails',
                'description' => 'Outlook stopped syncing since yesterday morning. I can see new emails on webmail but not on desktop.',
                'status' => 'in_progress',
                'priority' => 'medium',
                'category' => 'software',
                'support_level' => 'l2',
                'user_id' => $user->id,
                'assigned_to' => $admin->id,
                'escalated_by' => $agent->id,
            ],
            [
                'title' => 'Need access to shared mailbox',
                'description' => 'Please grant me access to the support@company.com shared mailbox.',
                'status' => 'open',
                'priority' => 'low',
                'category' => 'account',
                'user_id' => $user2->id,
                'assigned_to' => null,
            ],
        ];

        $created = [];
        foreach ($tickets as $data) {
            $created[] = Ticket::create($data);
        }

        foreach ([0, 1, 2, 4] as $i) {
            $created[$i]->assumptions()->create(['user_id' => $agent->id, 'support_level' => 'l1']);
        }
        $created[4]->assumptions()->create(['user_id' => $admin->id, 'support_level' => 'l2']);

        Comment::create([
            'ticket_id' => $created[0]->id,
            'user_id' => $agent->id,
            'is_internal' => true,
            'content' => 'Checked permissions. User is missing from the SP-Finance security group. Requesting approval from the manager.',
        ]);
        Comment::create([
            'ticket_id' => $created[0]->id,
            'user_id' => $agent->id,
            'is_internal' => false,
            'content' => 'Hi Joana, I found the cause. I requested the missing SharePoint permission and will update you once it is applied.',
        ]);
        Comment::create([
            'ticket_id' => $created[0]->id,
            'user_id' => $user->id,
            'is_internal' => false,
            'content' => 'Thank you! I need this before the end of the day if possible.',
        ]);

        Comment::create([
            'ticket_id' => $created[2]->id,
            'user_id' => $agent->id,
            'is_internal' => false,
            'content' => 'Password was reset and the user confirmed access was restored. Closing ticket.',
        ]);

        Comment::create([
            'ticket_id' => $created[4]->id,
            'user_id' => $admin->id,
            'is_internal' => false,
            'content' => 'We are checking the Outlook profile and sync status. Can you confirm if webmail works normally?',
        ]);
        Comment::create([
            'ticket_id' => $created[4]->id,
            'user_id' => $user->id,
            'is_internal' => false,
            'content' => 'Yes, webmail works fine. Only the desktop app is stuck.',
        ]);
    }
}
