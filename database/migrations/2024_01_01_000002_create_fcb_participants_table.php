<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        Schema::create($prefix . 'participants', function (Blueprint $table) use ($prefix) {
            $table->id();
            $table->foreignId('conversation_id')->constrained($prefix . 'conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_read_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['conversation_id', 'user_id']);
        });
    }

    public function down(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');
        Schema::dropIfExists($prefix . 'participants');
    }
};
