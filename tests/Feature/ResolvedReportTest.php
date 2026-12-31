<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResolvedReportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private function report(string $status): Report
    {
        $this->owner ??= User::factory()->create();

        return Report::create([
            'title' => $status, 'description' => $status, 'status' => $status, 'user_id' => $this->owner->id,
            'category_id' => Category::firstOrCreate(['name' => 'Pothole'], ['name_ar' => 'حفرة'])->id,
            'city_id' => City::firstOrCreate(['name' => 'Salé'], ['active' => true])->id,
        ]);
    }

    public function test_nobody_is_asked_to_confirm_a_resolved_report(): void
    {
        $resolved = $this->report('RESOLVED');
        $neighbour = User::factory()->create();

        $this->get(route('reports.show', $resolved))
            ->assertSee(__('report.resolved_note'))
            ->assertDontSee(__('report.confirm_hint'))
            ->assertDontSee(__('report.confirm'));

        foreach ([$neighbour, $this->owner] as $user) {
            $this->actingAs($user)->get(route('reports.show', $resolved))
                ->assertSee(__('report.resolved_note'))
                ->assertDontSee(__('report.confirm_hint'))
                ->assertDontSee(__('report.own_report_note'))
                ->assertDontSee('x-data="reportLike(', false);
        }

        $this->actingAs($neighbour)->postJson(route('reports.likes.toggle', $resolved))->assertForbidden();
        $this->assertSame(0, $resolved->likes()->count());
    }

    public function test_open_and_ongoing_reports_can_still_be_confirmed(): void
    {
        $neighbour = User::factory()->create();

        foreach (['OPEN', 'IN_PROGRESS'] as $status) {
            $report = $this->report($status);
            $this->actingAs($neighbour)->get(route('reports.show', $report))->assertSee('x-data="reportLike(', false);
            $this->actingAs($neighbour)->postJson(route('reports.likes.toggle', $report))->assertOk();
        }
    }

    public function test_the_reporter_cannot_delete_a_resolved_report(): void
    {
        $resolved = $this->report('RESOLVED');
        $open = $this->report('OPEN');

        $this->actingAs($this->owner)->get(route('dashboard'))
            ->assertSee('action="' . route('reports.destroy', $open) . '"', false)
            ->assertDontSee('action="' . route('reports.destroy', $resolved) . '"', false);

        $this->delete(route('reports.destroy', $resolved))->assertForbidden();
        $this->delete(route('reports.destroy', $open))->assertRedirect(route('dashboard'));

        $this->assertModelExists($resolved);
        $this->assertModelMissing($open);
    }

    public function test_the_report_page_offers_delete_only_where_it_is_allowed(): void
    {
        $open = $this->report('OPEN');
        $resolved = $this->report('RESOLVED');
        $button = fn (Report $report) => 'action="' . route('reports.destroy', $report) . '"';

        $this->get(route('reports.show', $open))->assertDontSee($button($open), false);
        $this->actingAs(User::factory()->create())->get(route('reports.show', $open))->assertDontSee($button($open), false);
        $this->actingAs($this->owner)->get(route('reports.show', $open))->assertSee($button($open), false);
        $this->actingAs($this->owner)->get(route('reports.show', $resolved))->assertDontSee($button($resolved), false);
    }
}
