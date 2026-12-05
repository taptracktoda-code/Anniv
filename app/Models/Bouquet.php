<?php

namespace App\Models;

class Bouquet extends AnniversaryRecord
{
    protected $table = 'bouquets';

    protected function casts(): array
    {
        return ['animation_settings' => 'array', 'is_animated' => 'boolean', 'is_published' => 'boolean'];
    }

    public function voiceMessage()
    {
        return $this->belongsTo(VoiceMessage::class);
    }
}
