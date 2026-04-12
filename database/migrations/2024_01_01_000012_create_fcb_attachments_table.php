<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        Schema::create($prefix . 'attachments', function (Blueprint $table) use ($prefix) {
            $table->id();
            $table->foreignId('message_id')->nullable()->constrained($prefix . 'messages')->cascadeOnDelete();
            $table->string('disk', 50)->default('public');
            $table->string('dir_path');
            $table->string('filename');
            $table->string('extension', 20);
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->string('media_group', 20)->default('document');
            $table->unsignedBigInteger('size');
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index('message_id');
        });
    }

    public function down(): void
    {
        $prefix = config('filament-chat-bubbles.table_prefix', 'fcb_');

        Schema::dropIfExists($prefix . 'attachments');
    }
};
