<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReportStatusChanged extends Notification
{
    public function __construct(private readonly Report $report)
    {
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $status = strtolower($this->report->status);
        $mail = (new MailMessage)
            ->subject(__('status_email.subject', ['title' => $this->report->title]))
            ->line(__("status_email.{$status}", ['title' => $this->report->title]));

        if ($this->report->status === 'REJECTED' && $this->report->rejection_reason) {
            $mail->line(__('status_email.reason', ['reason' => $this->report->rejection_reason]));
        }

        return $mail->action(__('status_email.view'), route('reports.show', $this->report));
    }
}
