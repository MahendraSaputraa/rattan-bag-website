<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'reseller_min_qty' => '10',
            'reseller_discount_percent' => '20',
            'whatsapp_number' => '6281238409120',
            'visit_retention_days' => '1095',
            'order_retention_days' => '1825',
            'visit_timeout_minutes' => '30',
            'store_address_id' => 'Jl. Raya Kerajinan No. 42, Gianyar, Bali 80571',
            'store_address_en' => 'Jl. Raya Kerajinan No. 42, Gianyar, Bali 80571',
            'store_email' => 'halo@balibelihandycraft.id',
            'store_hours_id' => 'Senin – Sabtu, 09.00 – 17.00 WITA',
            'store_hours_en' => 'Monday – Saturday, 09:00 – 17:00 WITA',
            'store_maps_url' => '',
            'store_maps_embed_url' => '',
            'wholesale_allow_mix_models' => '1',
            'wholesale_mix_note_id' => 'Pembeli wholesale dapat mencampur beberapa model dalam satu pesanan selama total jumlah memenuhi batas minimum.',
            'wholesale_mix_note_en' => 'Wholesale buyers may mix multiple models in a single order as long as the total quantity meets the minimum threshold.',
            'wholesale_lead_time_id' => '14 hingga 21 hari kerja',
            'wholesale_lead_time_en' => '14 to 21 working days',
        ];

        foreach ($defaults as $key => $value) {
            Setting::setValue($key, $value);
        }
    }
}
