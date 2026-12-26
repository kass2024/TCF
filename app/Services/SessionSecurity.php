<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SessionSecurity
{
    public const MAX_DEVICES = 2;

    public function claim(User $user, Request $request): bool
    {
        return $this->registerDevice($user, $request, $request->session()->getId());
    }

    public function registerDevice(User $user, Request $request, string $sessionId): bool
    {
        return DB::transaction(function () use ($user, $request, $sessionId): bool {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->adoptLegacySession($locked, $request, $sessionId);

            $existing = UserDevice::where('user_id', $locked->id)
                ->where('session_id', $sessionId)->first();
            if ($existing !== null) {
                $this->touchDevice($existing, $request);
                $this->syncLegacy($locked, $existing);

                return true;
            }

            if (! $locked->isAdmin() && UserDevice::where('user_id', $locked->id)->count() >= self::MAX_DEVICES) {
                return false;
            }

            $device = $this->createDevice($locked, $request, $sessionId);
            $this->syncLegacy($locked, $device);

            return true;
        }, 3);
    }

    public function deviceForSession(User $user, string $sessionId): ?UserDevice
    {
        return UserDevice::where('user_id', $user->id)->where('session_id', $sessionId)->first();
    }

    public function touchDevice(UserDevice $device, Request $request): void
    {
        $device->forceFill([
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 2000, ''),
            'last_seen_at' => now(),
        ])->save();
    }

    public function release(User $user, Request $request): void
    {
        $sessionId = $request->session()->getId();
        UserDevice::where('user_id', $user->id)->where('session_id', $sessionId)->delete();

        $remaining = UserDevice::where('user_id', $user->id)->latest('last_seen_at')->latest('id')->first();
        $user->forceFill([
            'active_session_id' => $remaining?->session_id,
            'active_device' => $remaining?->device_label,
        ])->save();
    }

    public function revoke(User $user, UserDevice $device): void
    {
        UserDevice::whereKey($device->id)->where('user_id', $user->id)->delete();
        DB::table(config('session.table', 'sessions'))->where('id', $device->session_id)->delete();

        if ($user->active_session_id === $device->session_id) {
            $remaining = UserDevice::where('user_id', $user->id)->latest('last_seen_at')->latest('id')->first();
            $user->forceFill([
                'active_session_id' => $remaining?->session_id,
                'active_device' => $remaining?->device_label,
            ])->save();
        }
    }

    public function touch(User $user): void
    {
        if ($user->last_seen_at === null || $user->last_seen_at->lt(now()->subMinutes(5))) {
            $user->forceFill(['last_seen_at' => now()])->saveQuietly();
        }
    }

    public function deviceLabel(?string $userAgent): string
    {
        $agent = Str::lower($userAgent ?? '');

        $browser = match (true) {
            str_contains($agent, 'edg') => 'Edge',
            str_contains($agent, 'chrome') => 'Chrome',
            str_contains($agent, 'firefox') => 'Firefox',
            str_contains($agent, 'safari') => 'Safari',
            default => 'Navigateur',
        };

        $platform = match (true) {
            str_contains($agent, 'iphone') => 'iPhone',
            str_contains($agent, 'ipad') => 'iPad',
            str_contains($agent, 'android') => 'Android',
            str_contains($agent, 'windows') => 'Windows',
            str_contains($agent, 'mac os') => 'macOS',
            str_contains($agent, 'linux') => 'Linux',
            default => 'appareil inconnu',
        };

        return $browser.' · '.$platform;
    }

    private function adoptLegacySession(User $user, Request $request, string $currentSessionId): void
    {
        $legacySession = $user->active_session_id;
        if (! is_string($legacySession) || $legacySession === '') {
            return;
        }

        if (UserDevice::where('user_id', $user->id)->where('session_id', $legacySession)->exists()) {
            return;
        }

        UserDevice::firstOrCreate(
            ['session_id' => $legacySession],
            [
                'user_id' => $user->id,
                'device_label' => $user->active_device ?: ($legacySession === $currentSessionId
                    ? $this->deviceLabel($request->userAgent())
                    : 'Appareil connecté'),
                'last_seen_at' => $user->last_seen_at ?? now(),
            ],
        );
    }

    private function createDevice(User $user, Request $request, string $sessionId): UserDevice
    {
        $label = $this->deviceLabel($request->userAgent());
        $existing = UserDevice::where('session_id', $sessionId)->first();
        if ($existing !== null) {
            abort_unless($existing->user_id === $user->id, 403);
            $this->touchDevice($existing, $request);

            return $existing;
        }

        return UserDevice::create([
            'user_id' => $user->id,
            'session_id' => $sessionId,
            'device_label' => $label,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 2000, ''),
            'last_seen_at' => now(),
        ]);
    }

    private function syncLegacy(User $user, UserDevice $device): void
    {
        $user->forceFill([
            'active_session_id' => $device->session_id,
            'active_device' => $device->device_label,
            'last_seen_at' => now(),
        ])->save();
    }
}
