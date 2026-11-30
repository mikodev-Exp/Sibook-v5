<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SuperUserSeeder::class,
            AdminSeeder::class,
            PengaturanSeeder::class,
            PersyaratanMagangSeeder::class,
            TimSeeder::class,
        ]);
    }
}