<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Test extends Model
{
    protected $fillable = [
        'slug', 'title', 'skill', 'description', 'duration_minutes',
        'level', 'pass_score', 'published', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'published' => 'boolean',
            'duration_minutes' => 'integer',
            'pass_score' => 'integer',
        ];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function scopePublished($query)
    {
        return $query->where('published', true);
    }

    public function skillLabel(): string
    {
        return match ($this->skill) {
            'listening' => 'Compréhension orale',
            'reading' => 'Compréhension écrite',
            'grammar' => 'Structures de la langue',
            default => ucfirst($this->skill),
        };
    }
}
