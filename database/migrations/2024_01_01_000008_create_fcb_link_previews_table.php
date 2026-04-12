<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        Schema::create($prefix . 'link_previews', function (Blueprint $table) {
            $table->id();
            $table->string('url', 2048);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('image_url', 2048)->nullable();
            $table->string('site_name')->nullable();
            $table->string('favicon_url', 2048)->nullable();
            $table->timestamp('fetched_at');
            $table->timestamp('created_at')->nullable();

            $table->unique('url');
        });

        Schema::create($prefix . 'message_link_preview', function (Blueprint $table) use ($prefix) {
            $table->foreignId('message_id')->constrained($prefix . 'messages')->cascadeOnDelete();
            $table->foreignId('link_preview_id')->constrained($prefix . 'link_previews')->cascadeOnDelete();

            $table->primary(['message_id', 'link_preview_id']);
        });
    }

    public function down(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        Schema::dropIfExists($prefix . 'message_link_preview');
        Schema::dropIfExists($prefix . 'link_previews');
    }
};
