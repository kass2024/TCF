<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Visitor extends Model
{
    protected $fillable = [
        'uuid', 'user_id', 'ip', 'user_agent', 'device', 'browser', 'os',
        'country_code', 'country', 'region', 'city', 'isp',
        'referrer', 'referrer_host', 'referrer_keyword', 'landing_page', 'current_page',
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
        'visits_count', 'pageviews_count', 'first_seen_at', 'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'visits_count' => 'integer',
            'pageviews_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pageviews(): HasMany
    {
        return $this->hasMany(VisitorPageview::class)->orderByDesc('visited_at')->orderByDesc('id');
    }

    public function displayName(): string
    {
        if ($this->user !== null) {
            return $this->user->name;
        }

        return 'Visiteur #'.strtoupper(substr($this->uuid, 0, 6));
    }

    public function locationLabel(): string
    {
        $parts = array_filter([$this->city, $this->region, $this->country]);
        return $parts === [] ? 'Localisation inconnue' : implode(', ', $parts);
    }
}
