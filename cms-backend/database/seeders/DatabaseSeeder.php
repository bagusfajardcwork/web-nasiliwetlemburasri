<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            AdminUserSeeder::class,
            ReferensiSeeder::class,
            ModulSeeder::class,
            ReferensiKategoriSeeder::class,
            ProdukSeeder::class,
        ]);
    }
}
