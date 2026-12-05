<?php

namespace App\Models;

class LoveLetter extends AnniversaryRecord
{
    protected $table = 'love_letters';

    protected function casts(): array
    {
        return ['typewriter_enabled' => 'boolean', 'is_published' => 'boolean'];
    }

    public function voiceMessage()
    {
        return $this->belongsTo(VoiceMessage::class);
    }
}
