<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Intentionally creates no accounts with known passwords. The only account
     * seeded is the Super Admin, and only if INITIAL_SUPERADMIN_* are set.
     */
    public function run(): void
    {
        $this->call(SuperAdminSeeder::class);
    }
}
