<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'loan_days' => '7',
            'pickup_days' => '2',
            'max_books' => '3',
            'late_fine_per_day' => '1000',
            'damaged_fine' => '50000',
            'lost_fine' => '200000',
            'opening_time' => '07:00',
            'closing_time' => '22:00',
        ];

        foreach ($defaults as $key => $value) {
            Setting::updateOrCreate(['setting_key' => $key], ['setting_value' => $value]);
        }
    }
}
