<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CitizenPhoneDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_only_covered_city_is_already_chosen(): void
    {
        $sale = City::create(['name' => 'Salé', 'active' => true]);
        City::create(['name' => 'Rabat', 'active' => false]);
        $selected = '/<option value="' . $sale->id . '"[^>]*\sselected/';

        $this->actingAs(User::factory()->create());
        $this->assertMatchesRegularExpression($selected, $this->get(route('reports.create'))->getContent());

        // With a real choice to make, nothing is chosen for the citizen.
        City::create(['name' => 'Fès', 'active' => true]);
        $this->assertDoesNotMatchRegularExpression($selected, $this->get(route('reports.create'))->getContent());
    }

    public function test_the_standard_categories_are_translated_in_french(): void
    {
        $this->seed(CategorySeeder::class);
        $custom = Category::create(['name' => 'Fontaine cassée', 'name_ar' => 'نافورة معطلة']);

        app()->setLocale('fr');

        $this->assertSame('Nid-de-poule', Category::firstWhere('name', 'Pothole')->display_name);
        $this->assertSame('Fontaine cassée', $custom->display_name);

        foreach (Category::where('id', '!=', $custom->id)->get() as $category) {
            $this->assertNotSame("category.{$category->name}", $category->display_name);
            $this->assertTrue(\Illuminate\Support\Facades\Lang::has("category.{$category->name}", 'fr', false), $category->name);
        }
    }
}
