<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Question extends Model
{
    protected $fillable = [
        'test_id', 'position', 'prompt', 'document',
        'audio_script', 'image', 'audio', 'explanation', 'available', 'source',
    ];

    protected function casts(): array
    {
        return ['available' => 'boolean', 'source' => 'array'];
    }

    public static function isPrivateMedia(?string $path): bool
    {
        return $path !== null && preg_match('~\A(pcloud-bank/mirror/[0-9]+|question-media/[a-zA-Z0-9]+\.[a-z0-9]+)\z~', $path) === 1;
    }

    public function imageSource(): ?string
    {
        return self::isPrivateMedia($this->image) ? $this->mediaRoute('image') : $this->image;
    }

    public function audioSource(): ?string
    {
        return self::isPrivateMedia($this->audio) ? $this->mediaRoute('audio') : null;
    }

    private function mediaRoute(string $kind): string
    {
        return route('tests.media', ['test' => $this->test->slug, 'question' => $this->id, 'kind' => $kind]);
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(Option::class)->orderBy('label');
    }

    public function correctOption(): HasOne
    {
        return $this->hasOne(Option::class)->where('is_correct', true);
    }
}
