<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryFrenchNameTest extends TestCase
{
    use RefreshDatabase;

    private const PHOTO = 'reports/categoryfrenchnametest.jpg';

    protected function tearDown(): void
    {
        Storage::disk('public')->delete(self::PHOTO);
        parent::tearDown();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function report(array $attributes = []): Report
    {
        return Report::create($attributes + [
            'title' => 'Broken streetlight',
            'description' => 'Broken streetlight',
            'status' => 'OPEN',
            'user_id' => User::factory()->create()->id,
            'category_id' => Category::firstOrCreate(['name' => 'Lighting'], ['name_ar' => 'الإنارة'])->id,
            'city_id' => City::firstOrCreate(['name' => 'Rabat'], ['active' => true])->id,
        ]);
    }

    public function test_a_category_can_be_given_a_french_name(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Fallen tree', 'name_fr' => 'Arbre tombé', 'name_ar' => 'شجرة ساقطة'])
            ->assertRedirect(route('admin.categories.index'));
        $category = Category::where('name', 'Fallen tree')->sole();

        foreach (['en' => 'Fallen tree', 'fr' => 'Arbre tombé', 'ar' => 'شجرة ساقطة'] as $locale => $name) {
            app()->setLocale($locale);
            $this->assertSame($name, $category->display_name);
        }

        $this->withSession(['locale' => 'fr'])->get(route('admin.categories.index'))->assertSee('Arbre tombé');
    }
}
