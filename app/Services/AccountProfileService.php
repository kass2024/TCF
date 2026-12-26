<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AccountProfileService
{
    public function updateProfile(User $user, array $data, ?UploadedFile $avatar = null, bool $removeAvatar = false): User
    {
        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ])->save();

        if ($avatar !== null) {
            $this->storeAvatar($user, $avatar);
        } elseif ($removeAvatar) {
            $this->removeAvatar($user);
        }

        return $user;
    }

    public function storeAvatar(User $user, UploadedFile $avatar): void
    {
        $this->removeAvatar($user);

        $extension = $avatar->guessExtension() ?: $avatar->extension() ?: 'jpg';
        $path = $avatar->storeAs('avatars', $user->id.'-'.Str::random(24).'.'.$extension, 'local');

        $user->forceFill(['avatar_path' => $path])->save();
    }

    public function removeAvatar(User $user): void
    {
        if (is_string($user->avatar_path) && $user->avatar_path !== '') {
            Storage::disk('local')->delete($user->avatar_path);
        }

        if ($user->avatar_path !== null) {
            $user->forceFill(['avatar_path' => null])->save();
        }
    }

    public function updatePassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password])->save();
    }
}
