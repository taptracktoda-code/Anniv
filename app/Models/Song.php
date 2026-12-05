<?php

namespace App\Models;

class Song extends AnniversaryRecord
{
    protected $table = 'songs';

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
