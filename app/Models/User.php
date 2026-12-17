<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'role'];

    protected $hidden = ['password', 'remember_token', 'active_session_id'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function activeEnrollment(): ?Enrollment
    {
        return $this->enrollments()->active()->latest('starts_at')->first();
    }

    public function practiceEnrollment(): ?Enrollment
    {
        return $this->enrollments()->active()->whereHas('plan', fn ($plan) => $plan->withPracticeTests())->latest('starts_at')->first();
    }

    public function hasPlatformAccess(): bool
    {
        return $this->isAdmin() || $this->practiceEnrollment() !== null;
    }
}
