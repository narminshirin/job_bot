<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vacancy extends Model
{
    protected $fillable = [
        'title',
        'company',
        'description',
        'location',
        'salary',
        'url',
        'source',
        'sent',
    ];

    protected $casts = [
        'sent' => 'boolean',
    ];

    public function scopeUnsent($query)
    {
        return $query->where('sent', false);
    }
}
