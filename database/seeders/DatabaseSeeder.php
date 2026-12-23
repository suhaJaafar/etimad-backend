<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the reference data everywhere, and the demo data outside production.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            AdminRoleSeeder::class,
            GovernorateSeeder::class,
            DocumentTypeSeeder::class,
        ]);

        if (app()->isProduction()) {
            return;
        }

        $this->call(DemoSeeder::class);
    }
}
