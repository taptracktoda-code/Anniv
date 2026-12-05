<?php

namespace App\Models;

class Invitation extends AnniversaryRecord
{
    protected $table = 'invitations';

    protected function casts(): array
    {
        return ['available_at' => 'datetime', 'expires_at' => 'datetime', 'is_published' => 'boolean'];
    }

    public function acceptances()
    {
        return $this->hasMany(InvitationAcceptance::class);
    }
}
