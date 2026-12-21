<?php

namespace Database\Seeders;

use App\Models\EnquiryCategory;
use App\Models\Lead;
use App\Models\Participation;
use App\Services\LeadService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Local/dev only: a few days of demo leads with proper reference numbers. */
class DemoLeadSeeder extends Seeder
{
    public function run(LeadService $leads): void
    {
        $categories = EnquiryCategory::query()->pluck('id');

        foreach (Participation::query()->with('event')->get() as $p) {
            $count = random_int(4, 12);
            for ($i = 0; $i < $count; $i++) {
                DB::transaction(function () use ($p, $leads, $categories, $i) {
                    Lead::factory()->forParticipation($p)->create([
                        'reference_no' => $leads->nextReference($p->event_id),
                        'enquiry_category_id' => $categories->random(),
                        'created_at' => now()->subDays($i % 4)->subMinutes(random_int(0, 600)),
                    ]);
                });
            }
        }
    }
}
