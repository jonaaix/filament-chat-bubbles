<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        Schema::table($prefix . 'conversations', function (Blueprint $table) {
            $table->string('type', 10)->default('direct')->after('id');
            $table->string('name')->nullable()->after('type');
        });
    }

    public function down(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        Schema::table($prefix . 'conversations', function (Blueprint $table) {
            $table->dropColumn(['type', 'name']);
        });
    }
};
