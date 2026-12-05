<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'reseller_min_qty' => '20',
            'reseller_discount_percent' => '15',
            'whatsapp_number' => '6281238409120',
            'visit_retention_days' => '365',
            'visit_timeout_minutes' => '30',
        ];

        foreach ($defaults as $key => $value) {
            Setting::setValue($key, $value);
        }
    }
}
