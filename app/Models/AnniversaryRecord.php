<?php

namespace App\Models;

use Database\Factories\AnniversaryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

abstract class AnniversaryRecord extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected static function newFactory(): AnniversaryFactory
    {
        return AnniversaryFactory::forRecord(static::class);
    }
}
