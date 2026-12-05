<?php

namespace App\Models;

class InvitationAcceptance extends AnniversaryRecord
{
    protected $casts = ['accepted_at' => 'datetime', 'notification_sent_at' => 'datetime', 'date_accepted_at' => 'datetime'];

    public function invitation()
    {
        return $this->belongsTo(Invitation::class);
    }
}
