<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminUserReportsTest extends TestCase
{
    use RefreshDatabase;

    private const PHOTO = 'reports/adminuserreportstest.jpg';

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

    public function test_the_user_page_lists_only_that_persons_reports(): void
    {
        $mine = $this->report();
        $other = $this->report(['title' => 'Overflowing bin']);

        $this->actingAs($this->admin())->get(route('admin.users.show', $mine->user))
            ->assertOk()
            ->assertSee(route('admin.reports.show', $mine), false)
            ->assertDontSee(route('admin.reports.show', $other), false);
    }
}
