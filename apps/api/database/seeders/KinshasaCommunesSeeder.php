<?php

namespace Database\Seeders;

use App\Models\Commune;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Les 24 communes de Kinshasa, regroupées par district.
 * Coordonnées et quartiers : à compléter à partir d'une source officielle
 * (voir docs/PROJECT_CONTEXT.md §5.3). Idempotent.
 */
class KinshasaCommunesSeeder extends Seeder
{
    private const COMMUNES = [
        'Funa' => ['Bandalungwa', 'Bumbu', 'Kalamu', 'Kasa-Vubu', 'Makala', 'Ngiri-Ngiri', 'Selembao'],
        'Lukunga' => ['Barumbu', 'Gombe', 'Kinshasa', 'Kintambo', 'Lingwala', 'Mont-Ngafula', 'Ngaliema'],
        'Mont-Amba' => ['Kisenso', 'Lemba', 'Limete', 'Matete', 'Ngaba'],
        'Tshangu' => ['Kimbanseke', 'Maluku', 'Masina', 'Ndjili', 'Nsele'],
    ];

    public function run(): void
    {
        foreach (self::COMMUNES as $district => $communes) {
            foreach ($communes as $name) {
                Commune::updateOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name, 'city' => 'Kinshasa', 'district' => $district],
                );
            }
        }
    }
}
