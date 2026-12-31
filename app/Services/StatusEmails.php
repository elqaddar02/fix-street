<?php

namespace App\Services;

use App\Models\Report;
use App\Notifications\ReportStatusChanged;
use Illuminate\Support\Facades\DB;

/**
 * Tells citizens by email when an admin changes their report's status.
 *
 * The change waits a minute first, because the admin list offers Undo and
 * people correct themselves: only the final status is sent, and nothing at all
 * if it ends up where it started. There is no queue worker to rely on, so
 * SendDueStatusEmails sends what is due after a page has been served.
 */
class StatusEmails
{
    private const DELAY_SECONDS = 60;

    public function changed(Report $report, string $previous): void
    {
        if (! config('features.status_emails') || $previous === $report->status) {
            return;
        }

        $row = DB::table('reports')->where('id', $report->id);
        $before = $row->value('status_before_email') ?? $previous;
        $undone = $before === $report->status;

        $row->update([
            'status_before_email' => $undone ? null : $before,
            'status_email_due_at' => $undone ? null : now()->addSeconds(self::DELAY_SECONDS),
        ]);
    }

    /** One per call: it runs at the end of someone's page load. */
    public function sendNextDue(): void
    {
        if (! config('features.status_emails')) {
            return;
        }

        $report = Report::with('user')
            ->where('status_email_due_at', '<=', now())
            ->orderBy('status_email_due_at')
            ->first();

        // Claimed before sending, so two visits at once can't send it twice.
        $claimed = $report && DB::table('reports')
            ->where('id', $report->id)
            ->whereNotNull('status_email_due_at')
            ->update(['status_email_due_at' => null, 'status_before_email' => null]);

        if (! $claimed || ! $report->user?->hasVerifiedEmail() || $report->user->active === false) {
            return;
        }

        // A mail server problem is logged, never shown to whoever loaded the page.
        rescue(fn () => $report->user->notify(new ReportStatusChanged($report)));
    }
}
