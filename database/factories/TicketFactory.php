<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;
use App\Models\Ticket;

class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    public function definition()
    {
        return [
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph,
            'status' => 'open',
            'priority' => $this->faker->randomElement(Ticket::PRIORITIES),
            'category' => $this->faker->randomElement(Ticket::CATEGORIES),
            'user_id' => User::factory(),
            'assigned_to' => null,
        ];
    }

    public function withStatus(string $status)
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
