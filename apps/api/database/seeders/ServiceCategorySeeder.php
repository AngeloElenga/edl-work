<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Catégories de prestations de départ (cahier §C.1), modifiables ensuite dans l'administration. */
class ServiceCategorySeeder extends Seeder
{
    /** Nom => icône (nom d'icône Lucide). */
    private const CATEGORIES = [
        'Bâtiment, maçonnerie et rénovation' => 'hammer',
        'Électricité et énergie solaire' => 'zap',
        'Plomberie et sanitaire' => 'droplets',
        'Peinture et décoration' => 'paintbrush',
        'Mécanique et réparation' => 'wrench',
        'Informatique, réseaux et développement' => 'monitor',
        'Design graphique et impression' => 'palette',
        'Photo et vidéo' => 'camera',
        'Marketing digital et communication' => 'megaphone',
        'Traduction et rédaction' => 'languages',
        'Comptabilité, fiscalité et gestion' => 'calculator',
        'Juridique et démarches administratives' => 'scale',
        'Nettoyage et entretien' => 'sparkles',
        'Transport, déménagement et livraison' => 'truck',
        'Événementiel et traiteur' => 'party-popper',
        'Couture et mode' => 'scissors',
        'Cours et accompagnement scolaire' => 'graduation-cap',
        'Agriculture et élevage' => 'leaf',
        'Sécurité et gardiennage' => 'shield',
        'Autre prestation' => 'briefcase',
    ];

    public function run(): void
    {
        $position = 0;
        foreach (self::CATEGORIES as $name => $icon) {
            $category = ServiceCategory::firstOrNew(['slug' => Str::slug($name)]);
            $category->fill(['name' => $name, 'icon' => $icon, 'position' => $position += 10]);
            $category->slug = Str::slug($name);
            $category->save();
        }
    }
}
