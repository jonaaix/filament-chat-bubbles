<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        Schema::table($prefix . 'messages', function (Blueprint $table) {
            $table->index('created_at');
        });

        Schema::table($prefix . 'user_presence', function (Blueprint $table) {
            $table->index('last_seen_at');
        });
    }

    public function down(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        Schema::table($prefix . 'messages', function (Blueprint $table) use ($prefix) {
            $table->dropIndex($prefix . 'messages_created_at_index');
        });

        Schema::table($prefix . 'user_presence', function (Blueprint $table) use ($prefix) {
            $table->dropIndex($prefix . 'user_presence_last_seen_at_index');
        });
    }
};