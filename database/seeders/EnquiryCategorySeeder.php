<?php

namespace Database\Seeders;

use App\Models\EnquiryCategory;
use Illuminate\Database\Seeder;

class EnquiryCategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = ['Product enquiry', 'Dealer / distributor', 'Bulk purchase', 'Price quotation', 'Service & support', 'Partnership', 'Other'];

        foreach ($names as $i => $name) {
            EnquiryCategory::query()->firstOrCreate(['name' => $name], ['sort_order' => ($i + 1) * 10, 'is_active' => true]);
        }
    }
}
