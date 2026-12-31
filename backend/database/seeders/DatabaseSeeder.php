<?php

namespace Database\Seeders;

use App\Models\EventCategory;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Angaben aus Impressum und Fusszeile der bisherigen Website.
        $settings = [
            'site_name' => ['Name der Website', 'Altlieferinger'],
            'tagline' => ['Untertitel', 'Alumni und Freunde des Privatgymnasiums der Herz-Jesu-Missionare'],
            'address' => ['Anschrift', "Schönleitenstraße 1\n5020 Salzburg-Liefering"],
            'email' => ['E-Mail', 'info@altlieferinger.at'],
            'iban' => ['IBAN', 'AT17 3503 4000 0007 4138'],
            'bic' => ['BIC', 'RVSAAT2S034'],
        ];
        foreach ($settings as $key => [$label, $value]) {
            Setting::firstOrCreate(['key' => $key], ['label' => $label, 'value' => $value]);
        }

        foreach (['Verein', 'Schule', 'Fest', 'Klassentreffen'] as $name) {
            EventCategory::firstOrCreate(['name' => $name]);
        }
    }
}
