<?php

namespace Aaix\FilamentChatBubbles\Database\Factories;

use Aaix\FilamentChatBubbles\Models\ChatParticipant;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatParticipantFactory extends Factory
{
    protected $model = ChatParticipant::class;

    public function definition(): array
    {
        return [
            'conversation_id' => null,
            'user_id' => null,
            'last_read_at' => null,
            'created_at' => now(),
        ];
    }
}
