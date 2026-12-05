<?php

namespace App\Jobs;

use App\Models\InvitationAcceptance;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Mail;

class SendAcceptance implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $acceptanceId, public string $email) {}

    public function middleware(): array
    {
        return [(new WithoutOverlapping('acceptance-email-'.$this->acceptanceId))->releaseAfter(15)->expireAfter(120)];
    }

    public function handle(): void
    {
        $record = InvitationAcceptance::find($this->acceptanceId);
        if (! $record || $record->notification_sent_at) {
            return;
        }

        Mail::raw('Your anniversary invitation has been accepted. Your special surprise is now being experienced.', function ($message) {
            $message->to($this->email)->subject('She Accepted Your Anniversary Invitation!');
        });

        $record->update(['notification_sent_at' => now()]);
    }
}
