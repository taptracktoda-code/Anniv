<?php

namespace App\Models;

class Memory extends AnniversaryRecord
{
    protected $table = 'memories';

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
