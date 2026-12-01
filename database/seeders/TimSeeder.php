<?php

namespace Database\Seeders;

use App\Models\Tim;
use Illuminate\Database\Seeder;

class TimSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tims = [
            'Distribusi',
            'IPDS',
            'Neraca',
            'POTIK',
            'Sosial',
            'ZI',
        ];

        foreach ($tims as $nama) {
            Tim::updateOrCreate(
                ['nama' => $nama],
                ['aktif' => true]
            );
        }
    }
}
