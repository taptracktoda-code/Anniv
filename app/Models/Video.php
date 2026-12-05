<?php

namespace App\Models;

class Video extends AnniversaryRecord
{
    protected $table = 'videos';

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
