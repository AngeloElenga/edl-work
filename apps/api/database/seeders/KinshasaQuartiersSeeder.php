<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Commune;
use App\Models\Quartier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Les 365 quartiers administratifs de Kinshasa (Hôtel de Ville, 19 juin 2024).
 */
class KinshasaQuartiersSeeder extends Seeder
{
    public function run(): void
    {
        $kinshasa = City::where('slug', 'kinshasa')->firstOrFail();
        $data = require database_path('data/kinshasa_quartiers.php');

        foreach ($data as $communeName => $quartiers) {
            $commune = Commune::where('city_id', $kinshasa->id)->where('slug', Str::slug($communeName))->first()
                ?? throw new RuntimeException("Commune inconnue : {$communeName}");

            foreach ($quartiers as $name) {
                Quartier::updateOrCreate(['commune_id' => $commune->id, 'slug' => Str::slug($name)], ['name' => $name]);
            }
        }
    }
}
