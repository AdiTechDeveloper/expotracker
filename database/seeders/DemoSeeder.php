<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Exhibitor;
use App\Models\Participation;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Local/dev only: demo events, exhibitors, stalls and an exhibitor login. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Event::query()->exists()) {
            $this->command?->info('Demo data skipped (events already exist).');

            return;
        }

        $eventA = Event::factory()->create(['name' => 'Build India Expo', 'code' => 'BIE26', 'city' => 'Ahmedabad', 'status' => EventStatus::Active]);
        $eventB = Event::factory()->create(['name' => 'Pharma Tech Summit', 'code' => 'PTS26', 'city' => 'Mumbai', 'status' => EventStatus::Active,
            'start_date' => today()->addDays(10), 'end_date' => today()->addDays(12)]);
        Event::factory()->draft()->create(['name' => 'AgriExpo 2027', 'code' => 'AGX27', 'start_date' => today()->addMonths(3), 'end_date' => today()->addMonths(3)->addDays(2)]);

        $exhibitors = Exhibitor::factory()->count(6)->create();

        foreach ($exhibitors as $i => $exhibitor) {
            Participation::factory()->create(['event_id' => $eventA->id, 'exhibitor_id' => $exhibitor->id, 'stall_number' => 'A-'.(101 + $i), 'hall' => 'Hall 1']);
            if ($i < 3) {
                Participation::factory()->create(['event_id' => $eventB->id, 'exhibitor_id' => $exhibitor->id, 'stall_number' => 'B-'.(201 + $i), 'hall' => 'Hall 2']);
            }
        }

        // Demo exhibitor login: demo.exhibitor / Demo@12345 (local only).
        User::factory()->exhibitor($exhibitors->first())->create([
            'name' => $exhibitors->first()->contact_person,
            'username' => 'demo.exhibitor',
            'email' => null,
            'password' => 'Demo@12345',
        ]);

        if (class_exists(\Database\Seeders\DemoLeadSeeder::class)) {
            $this->call(DemoLeadSeeder::class);
        }

        $this->command?->info('Demo data created. Exhibitor login: demo.exhibitor / Demo@12345');
    }
}
