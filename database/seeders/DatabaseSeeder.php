<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SuperAdminSeeder::class,
            EnquiryCategorySeeder::class,
            WhatsAppDefaultSeeder::class,
        ]);

        // Demo data only on request: SEED_DEMO_DATA=true (and never in production).
        if (config('expotrack.seed_demo') && ! app()->environment('production')) {
            $this->call(DemoSeeder::class);
        }
    }
}
