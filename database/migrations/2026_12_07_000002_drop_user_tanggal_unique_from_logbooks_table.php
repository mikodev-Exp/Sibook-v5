<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logbooks', function (Blueprint $table) {
            $table->index('user_id');
        });

        Schema::table('logbooks', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::table('logbooks', function (Blueprint $table) {
            $table->unique(['user_id', 'tanggal']);
        });

        Schema::table('logbooks', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });
    }
};
