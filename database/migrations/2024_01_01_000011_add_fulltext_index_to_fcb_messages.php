<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $table = config('filament-chat-bubbles.table_prefix', 'fcb_') . 'messages';

        DB::statement("ALTER TABLE `{$table}` ADD FULLTEXT INDEX `fcb_messages_body_fulltext` (`body`)");
    }

    public function down(): void
    {
        $table = config('filament-chat-bubbles.table_prefix', 'fcb_') . 'messages';

        DB::statement("ALTER TABLE `{$table}` DROP INDEX `fcb_messages_body_fulltext`");
    }
};
