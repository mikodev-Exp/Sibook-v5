<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengaturan_magangs')) {
            return;
        }

        $rows = DB::table('pengaturan_magangs')
            ->select(['id', 'catatan_status', 'catatan_persyaratan'])
            ->get();

        foreach ($rows as $row) {
            $updates = [];
            foreach (['catatan_status', 'catatan_persyaratan'] as $col) {
                $val = $row->{$col};
                if (is_string($val) && stripos($val, 'sibook') !== false) {
                    $updates[$col] = preg_replace('/sibook/i', 'MAGISTRA', $val);
                }
            }
            if (! empty($updates)) {
                DB::table('pengaturan_magangs')->where('id', $row->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Perubahan teks merek ke MAGISTRA tidak perlu di-rollback.
    }
};
