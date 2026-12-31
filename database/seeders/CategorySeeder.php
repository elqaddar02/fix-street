<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Pothole', 'name_fr' => 'Nid-de-poule', 'name_ar' => 'حفرة'],
            ['name' => 'Garbage', 'name_fr' => 'Déchets', 'name_ar' => 'قمامة'],
            ['name' => 'Broken Light', 'name_fr' => 'Éclairage en panne', 'name_ar' => 'إضاءة مكسورة'],
            ['name' => 'Flooding', 'name_fr' => 'Inondation', 'name_ar' => 'فيضان'],
            ['name' => 'Road Damage', 'name_fr' => 'Chaussée endommagée', 'name_ar' => 'تلف الطريق'],
            ['name' => 'Graffiti', 'name_fr' => 'Graffiti', 'name_ar' => 'كتابة على الجدران'],
            ['name' => 'Broken Sidewalk', 'name_fr' => 'Trottoir endommagé', 'name_ar' => 'رصيف مكسور'],
            ['name' => 'Other', 'name_fr' => 'Autre', 'name_ar' => 'أخرى'],
        ];

        foreach ($categories as $categoryData) {
            Category::firstOrCreate(
                ['name' => $categoryData['name']],
                ['name_fr' => $categoryData['name_fr'], 'name_ar' => $categoryData['name_ar']]
            );
        }
    }
}
