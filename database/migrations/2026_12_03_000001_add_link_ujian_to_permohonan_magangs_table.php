<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan_magangs', function (Blueprint $table) {
            $table->unsignedTinyInteger('link_ujian_slot')->nullable();
            $table->text('link_ujian')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('permohonan_magangs', function (Blueprint $table) {
            $table->dropColumn(['link_ujian_slot', 'link_ujian']);
        });
    }
};
