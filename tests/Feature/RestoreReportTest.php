<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RestoreReportTest extends TestCase
{
    use RefreshDatabase;

    private const PHOTO = 'reports/restorereporttest.jpg';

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

    public function test_a_deleted_report_disappears_and_can_be_restored(): void
    {
        Storage::disk('public')->put(self::PHOTO, 'photo');
        $report = $this->report(['image' => self::PHOTO]);
        $admin = $this->admin();

        $this->actingAs($admin)->delete(route('admin.reports.destroy', $report))->assertRedirect(route('admin.reports.index'));

        $this->assertSoftDeleted($report);
        Storage::disk('public')->assertExists(self::PHOTO);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Delete', 'model' => 'Report', 'model_id' => $report->id]);
        $this->get(route('reports.show', $report))->assertNotFound();
        $this->get(route('reports.index'))->assertDontSee($report->title);
        $this->get(route('admin.reports.deleted'))->assertOk()->assertSee($report->title);

        $this->patch(route('admin.reports.restore', $report))->assertRedirect(route('admin.reports.show', $report));

        $this->assertNotSoftDeleted($report);
        $this->get(route('reports.show', $report))->assertOk();
    }

    public function test_a_report_can_only_be_deleted_for_good_from_the_deleted_list(): void
    {
        Storage::disk('public')->put(self::PHOTO, 'photo');
        $report = $this->report(['image' => self::PHOTO]);
        $this->actingAs($this->admin());

        $this->delete(route('admin.reports.forceDestroy', $report))->assertNotFound();
        $this->assertModelExists($report);

        $report->delete();
        $this->delete(route('admin.reports.forceDestroy', $report))->assertRedirect(route('admin.reports.deleted'));

        $this->assertModelMissing($report);
        Storage::disk('public')->assertMissing(self::PHOTO);
    }

    public function test_a_category_used_by_a_deleted_report_is_kept(): void
    {
        $report = $this->report();
        $report->delete();

        $this->actingAs($this->admin())->delete(route('admin.categories.destroy', $report->category_id))->assertSessionHas('error');

        $this->assertModelExists($report->category);
    }
}
