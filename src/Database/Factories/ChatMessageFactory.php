<?php

namespace Aaix\FilamentChatBubbles\Database\Factories;

use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatMessageFactory extends Factory
{
    protected $model = ChatMessage::class;

    public function definition(): array
    {
        return [
            'conversation_id' => null,
            'user_id' => null,
            'body' => $this->faker->sentence(),
            'created_at' => now(),
        ];
    }
}
