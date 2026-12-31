<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportStatusChanged;
use App\Services\StatusEmails;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StatusEmailTest extends TestCase
{
    use RefreshDatabase;

    private Report $report;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['features.status_emails' => true]);

        $this->report = Report::create([
            'title' => 'Lampadaire cassé',
            'description' => 'Lampadaire cassé',
            'status' => 'OPEN',
            'user_id' => User::factory()->create(['email_verified_at' => now()])->id,
            'category_id' => Category::create(['name' => 'Lighting'])->id,
            'city_id' => City::create(['name' => 'Rabat', 'active' => true])->id,
        ]);

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
    }

    private function setStatus(string $status, array $more = []): void
    {
        $this->patch(route('admin.reports.updateStatus', $this->report), ['status' => $status] + $more);
    }

    public function test_the_citizen_is_emailed_once_a_minute_has_passed(): void
    {
        $this->setStatus('RESOLVED');
        $this->get('/about');
        Notification::assertNothingSent();

        $this->travel(61)->seconds();
        $this->get('/about');
        $this->get('/about');

        Notification::assertSentToTimes($this->report->user, ReportStatusChanged::class, 1);
    }

    public function test_an_undone_change_sends_nothing(): void
    {
        $this->setStatus('REJECTED');
        $this->setStatus('OPEN');

        $this->travel(61)->seconds();
        $this->get('/about');

        Notification::assertNothingSent();
    }

    public function test_bulk_changes_are_emailed_too(): void
    {
        $this->post(route('admin.reports.bulkUpdateStatus'), ['report_ids' => [$this->report->id], 'bulk_status' => 'IN_PROGRESS']);

        $this->travel(61)->seconds();
        app(StatusEmails::class)->sendNextDue();

        Notification::assertSentTo($this->report->user, ReportStatusChanged::class);
    }

    public function test_nothing_is_sent_when_switched_off_or_unverified(): void
    {
        $this->report->user->forceFill(['email_verified_at' => null])->save();
        $this->setStatus('RESOLVED');
        $this->travel(61)->seconds();
        app(StatusEmails::class)->sendNextDue();

        config(['features.status_emails' => false]);
        $this->report->user->forceFill(['email_verified_at' => now()])->save();
        $this->setStatus('IN_PROGRESS');
        $this->travel(61)->seconds();
        app(StatusEmails::class)->sendNextDue();

        Notification::assertNothingSent();
    }

    public function test_the_email_gives_the_status_and_the_reason_in_every_language(): void
    {
        $this->report->update(['status' => 'REJECTED', 'rejection_reason' => 'Doublon']);

        foreach (['en', 'fr', 'ar'] as $locale) {
            app()->setLocale($locale);
            $html = (string) (new ReportStatusChanged($this->report))->toMail($this->report->user)->render();

            $this->assertStringContainsString('Lampadaire cassé', $html);
            $this->assertStringContainsString('Doublon', $html);
            $this->assertStringNotContainsString('status_email.', $html);
            $locale === 'en' || $this->assertStringNotContainsString('Regards,', $html);
            $locale === 'en' || $this->assertStringNotContainsString('having trouble', $html);
            $locale === 'en' || $this->assertStringNotContainsString('All rights', $html);
        }
    }

    public function test_the_language_a_person_uses_is_remembered(): void
    {
        $citizen = $this->report->user;

        $this->actingAs($citizen)->withSession(['locale' => 'ar'])->get('/about');

        $this->assertSame('ar', $citizen->fresh()->preferredLocale());
    }
}
