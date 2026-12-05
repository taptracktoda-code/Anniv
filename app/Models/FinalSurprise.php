<?php

namespace App\Models;

class FinalSurprise extends AnniversaryRecord
{
    protected $table = 'final_surprises';

    protected function casts(): array
    {
        return ['replay_enabled' => 'boolean', 'is_animated' => 'boolean', 'is_published' => 'boolean'];
    }

    public function voiceMessage()
    {
        return $this->belongsTo(VoiceMessage::class);
    }

    public function video()
    {
        return $this->belongsTo(Video::class);
    }
}
