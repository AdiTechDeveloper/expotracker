<?php

namespace App\Console\Commands;

use Database\Seeders\EnquiryCategorySeeder;
use Database\Seeders\SuperAdminSeeder;
use Database\Seeders\WhatsAppDefaultSeeder;
use Illuminate\Console\Command;

/** Production-safe first-run setup: migrations + the seeders that never create demo data. */
class Install extends Command
{
    protected $signature = 'expotrack:install {--no-migrate : Skip running migrations}';

    protected $description = 'Run migrations and create the super admin, enquiry categories and default WhatsApp account (safe to re-run)';

    public function handle(): int
    {
        if (! $this->option('no-migrate')) {
            $this->call('migrate', ['--force' => true]);
        }

        foreach ([SuperAdminSeeder::class, EnquiryCategorySeeder::class, WhatsAppDefaultSeeder::class] as $seeder) {
            $this->call('db:seed', ['--class' => $seeder, '--force' => true]);
        }

        $this->info('ExpoTrack is installed. Log in with SUPER_ADMIN_EMAIL from .env.');

        return self::SUCCESS;
    }
}
