<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Buat tabel tims
        if (!Schema::hasTable('tims')) {
            Schema::create('tims', function (Blueprint $table) {
                $table->id();
                $table->string('nama')->unique();
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        }

        // 2. Tambah kolom tim_id ke tabel magangs
        if (Schema::hasTable('magangs') && !Schema::hasColumn('magangs', 'tim_id')) {
            Schema::table('magangs', function (Blueprint $table) {
                $table->foreignId('tim_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('tims')
                    ->nullOnDelete();
            });
        }

        // 3. Tambah kolom jurusan_id ke tabel mahasiswa_profiles jika belum ada
        if (Schema::hasTable('mahasiswa_profiles') && !Schema::hasColumn('mahasiswa_profiles', 'jurusan_id')) {
            Schema::table('mahasiswa_profiles', function (Blueprint $table) {
                $table->foreignId('jurusan_id')
                    ->nullable()
                    ->after('program_studi')
                    ->constrained('jurusans')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('magangs') && Schema::hasColumn('magangs', 'tim_id')) {
            Schema::table('magangs', function (Blueprint $table) {
                $table->dropForeign(['tim_id']);
                $table->dropColumn('tim_id');
            });
        }

        if (Schema::hasTable('tims')) {
            Schema::dropIfExists('tims');
        }

        if (Schema::hasTable('mahasiswa_profiles') && Schema::hasColumn('mahasiswa_profiles', 'jurusan_id')) {
            Schema::table('mahasiswa_profiles', function (Blueprint $table) {
                $table->dropForeign(['jurusan_id']);
                $table->dropColumn('jurusan_id');
            });
        }
    }
};
