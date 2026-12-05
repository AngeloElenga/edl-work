<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Commune;
use App\Models\Province;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Provinces, villes et communes de la RDC (database/data/rdc_geographie.php).
 * Les quartiers de Kinshasa sont chargés par KinshasaQuartiersSeeder.
 * Idempotent : n'efface jamais les ajouts faits depuis l'administration.
 */
class GeographySeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('data/rdc_geographie.php');

        foreach ($data as $provinceName => $cities) {
            $province = Province::updateOrCreate(['slug' => Str::slug($provinceName)], ['name' => $provinceName]);

            foreach ($cities as $cityName => [$kind, $isCapital, $latitude, $longitude, $communes]) {
                $city = City::updateOrCreate(['slug' => Str::slug($cityName)], [
                    'province_id' => $province->id,
                    'name' => $cityName,
                    'kind' => $kind,
                    'is_capital' => $isCapital,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                ]);

                $byDistrict = array_is_list($communes) ? [null => $communes] : $communes;

                foreach ($byDistrict as $district => $names) {
                    foreach ($names as $name) {
                        Commune::updateOrCreate(
                            ['city_id' => $city->id, 'slug' => Str::slug($name)],
                            ['name' => $name, 'district' => $district === '' ? null : $district],
                        );
                    }
                }
            }
        }
    }
}
