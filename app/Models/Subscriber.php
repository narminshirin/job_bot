<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscriber extends Model
{
    protected $fillable = [
        'chat_id',
        'username',
        'first_name',
        'email',
        'whatsapp_number',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
        'chat_id' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }
}
