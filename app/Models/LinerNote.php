<?php

namespace App\Models;

class LinerNote extends AnniversaryRecord
{
    protected $table = 'liner_notes';

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
