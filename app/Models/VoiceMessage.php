<?php

namespace App\Models;

class VoiceMessage extends AnniversaryRecord
{
    protected $table = 'voice_messages';

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
