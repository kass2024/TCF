<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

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
        if (! $avatar->isValid()) {
            throw new RuntimeException('Le fichier envoyé est invalide.');
        }

        $disk = Storage::disk('local');
        if (! $disk->directoryExists('avatars')) {
            $disk->makeDirectory('avatars');
        }

        $extension = strtolower((string) ($avatar->extension() ?: $avatar->getClientOriginalExtension() ?: 'jpg'));
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $extension = 'jpg';
        }

        $filename = $user->id.'-'.Str::random(24).'.'.$extension;
        $path = $avatar->storeAs('avatars', $filename, 'local');
        if (! is_string($path) || $path === '' || ! $disk->exists($path)) {
            throw new RuntimeException('La photo n’a pas pu être enregistrée sur le serveur.');
        }

        $previous = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path])->save();

        if (is_string($previous) && $previous !== '' && $previous !== $path) {
            $disk->delete($previous);
        }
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
