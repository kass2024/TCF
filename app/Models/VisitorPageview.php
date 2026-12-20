<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitorPageview extends Model
{
    protected $fillable = [
        'visitor_id', 'user_id', 'url', 'path', 'route_name', 'referrer',
        'referrer_host', 'visited_at', 'duration_seconds', 'scroll_depth',
    ];

    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
            'duration_seconds' => 'integer',
            'scroll_depth' => 'integer',
        ];
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
