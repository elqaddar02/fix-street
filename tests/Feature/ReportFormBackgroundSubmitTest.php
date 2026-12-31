<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesReportPhotos;
use Tests\TestCase;

/**
 * The report form sends itself in the background, so that a refusal doesn't
 * reload the page and lose the chosen photo.
 */
class ReportFormBackgroundSubmitTest extends TestCase
{
    use MakesReportPhotos;
    use RefreshDatabase;

    private User $citizen;
    private array $payload;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->citizen = User::factory()->create();
        $this->payload = [
            'title' => 'Broken light',
            'category_id' => Category::create(['name' => 'Lighting', 'name_ar' => 'الإنارة'])->id,
            'city_id' => City::create(['name' => 'Salé', 'name_ar' => 'سلا', 'active' => true, 'latitude' => 34.0386, 'longitude' => -6.8159])->id,
            'latitude' => 34.0481,
            'longitude' => -6.7951,
        ];
    }

    private function send(string $method, string $url, array $data)
    {
        return $this->actingAs($this->citizen)->call($method, $url, $data, [], array_filter(['image' => $data['image'] ?? null]), ['HTTP_ACCEPT' => 'application/json']);
    }

    public function test_a_refusal_is_answered_with_the_errors(): void
    {
        $this->send('POST', route('reports.store'), ['latitude' => 48.85, 'longitude' => 2.35, 'image' => $this->reportPhoto()] + $this->payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->assertDatabaseCount('reports', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_new_report_leads_to_the_dashboard_with_a_confirmation(): void
    {
        $this->send('POST', route('reports.store'), ['image' => $this->reportPhoto()] + $this->payload)
            ->assertOk()
            ->assertExactJson(['redirect' => route('dashboard')]);

        $this->assertDatabaseCount('reports', 1);
        $this->get(route('dashboard'))->assertSee(__('flash.report_created'));
    }

    public function test_an_edit_leads_to_the_dashboard_with_a_confirmation(): void
    {
        $report = Report::create($this->payload + ['description' => 'Broken light', 'status' => 'OPEN', 'user_id' => $this->citizen->id]);

        $this->send('PATCH', route('reports.update', $report), ['title' => 'Two broken lights'] + $this->payload)
            ->assertOk()
            ->assertExactJson(['redirect' => route('dashboard')]);

        $this->assertSame('Two broken lights', $report->fresh()->title);
        $this->get(route('dashboard'))->assertSee(__('flash.report_updated'));
    }
}
