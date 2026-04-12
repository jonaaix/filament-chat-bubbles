<?php

namespace Aaix\FilamentChatBubbles\Database\Factories;

use Aaix\FilamentChatBubbles\Models\ChatReaction;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatReactionFactory extends Factory
{
    protected $model = ChatReaction::class;

    public function definition(): array
    {
        return [
            'message_id' => null,
            'user_id' => null,
            'emoji' => $this->faker->randomElement(['👍', '❤️', '😂', '😮', '😢', '🙏']),
            'created_at' => now(),
        ];
    }
}
