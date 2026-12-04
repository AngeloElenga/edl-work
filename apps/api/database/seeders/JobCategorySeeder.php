<?php

namespace Database\Seeders;

use App\Models\JobCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class JobCategorySeeder extends Seeder
{
    private const CATEGORIES = [
        'Administration et secrétariat', 'Agriculture et élevage', 'Banque et finance', 'Bâtiment et travaux publics',
        'Commerce et vente', 'Comptabilité et gestion', 'Communication et marketing', 'Éducation et formation',
        'Électricité et énergie', 'Hôtellerie et restauration', 'Informatique et développement', 'Juridique',
        'Logistique et transport', 'Maintenance et réparation', 'Mines et industrie', 'Ressources humaines',
        'Santé', 'Sécurité et gardiennage', 'Services à la personne', 'Télécommunications', 'Autre',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $name) {
            JobCategory::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
