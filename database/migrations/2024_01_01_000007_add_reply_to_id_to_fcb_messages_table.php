<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        Schema::table($prefix . 'messages', function (Blueprint $table) use ($prefix) {
            $table->foreignId('reply_to_id')->nullable()->after('body')
                ->constrained($prefix . 'messages')->nullOnDelete();
            $table->index('reply_to_id');
        });
    }

    public function down(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        Schema::table($prefix . 'messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reply_to_id');
        });
    }
};
