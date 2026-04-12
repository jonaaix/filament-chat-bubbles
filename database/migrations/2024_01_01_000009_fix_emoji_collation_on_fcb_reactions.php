<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $table = config('filament-chat-bubbles.table_prefix', 'fcb_') . 'reactions';

        Schema::table($table, function (Blueprint $table) {
            $table->string('emoji', 32)->change();
        });

        DB::table($table)->orderBy('id')->each(function ($row) use ($table) {
            if (!ctype_xdigit($row->emoji)) {
                DB::table($table)->where('id', $row->id)->update(['emoji' => bin2hex($row->emoji)]);
            }
        });
    }

    public function down(): void
    {
        $table = config('filament-chat-bubbles.table_prefix', 'fcb_') . 'reactions';

        DB::table($table)->orderBy('id')->each(function ($row) use ($table) {
            $decoded = @hex2bin($row->emoji);
            if ($decoded !== false && mb_check_encoding($decoded, 'UTF-8')) {
                DB::table($table)->where('id', $row->id)->update(['emoji' => $decoded]);
            }
        });

        Schema::table($table, function (Blueprint $table) {
            $table->string('emoji', 10)->change();
        });
    }
};
