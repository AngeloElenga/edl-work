<?php

namespace Database\Seeders;

use App\Models\CourseCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CourseCategorySeeder extends Seeder
{
    private const CATEGORIES = [
        'Agriculture et agroalimentaire', 'Bureautique', 'Commerce et vente', 'Comptabilité, gestion et finance',
        'Couture, mode et esthétique', 'Développement personnel et compétences relationnelles', 'Éducation et pédagogie',
        'Électricité, énergie et froid', 'Entrepreneuriat', 'Hôtellerie et restauration', 'Informatique et développement',
        'Langues', 'Logistique et transport', 'Marketing et communication', 'Mécanique et maintenance',
        'Bâtiment et travaux publics', 'Ressources humaines', 'Santé, hygiène et sécurité au travail', 'Autre',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $name) {
            CourseCategory::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
