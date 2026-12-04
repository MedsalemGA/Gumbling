<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invention extends Model
{
    public $incrementing = false;

    protected $fillable = [
        'id', 'name', 'domain', 'year', 'origin',
        'rarity', 'difficulty', 'serial', 'story',
    ];

    protected $casts = [
        'year' => 'integer',
        'difficulty' => 'integer',
    ];
}
