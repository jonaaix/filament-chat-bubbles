<?php

namespace Aaix\FilamentChatBubbles\Database\Factories;

use Aaix\FilamentChatBubbles\Models\ChatConversation;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatConversationFactory extends Factory
{
    protected $model = ChatConversation::class;

    public function definition(): array
    {
        return [
            'type' => 'direct',
            'name' => null,
        ];
    }

    public function group(string $name = null): static
    {
        return $this->state([
            'type' => 'group',
            'name' => $name ?? $this->faker->words(2, true),
        ]);
    }
}
