<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AssistantConversation extends Model
{
    protected $fillable = ['public_id', 'user_id', 'title', 'page', 'last_message_at'];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AssistantMessage::class)->orderBy('created_at')->orderBy('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(AssistantMessage::class)->latestOfMany();
    }

    public function displayName(): string
    {
        return $this->user?->name ?? 'Visiteur';
    }

    public function displayEmail(): ?string
    {
        return $this->user?->email;
    }
}
