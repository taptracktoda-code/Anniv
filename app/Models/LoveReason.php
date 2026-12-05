<?php

namespace App\Models;

class LoveReason extends AnniversaryRecord
{
    protected $table = 'love_reasons';

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
