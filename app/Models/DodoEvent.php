<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DodoEvent extends Model
{
    protected $fillable = ['webhook_id', 'type', 'payload', 'processed_at'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
