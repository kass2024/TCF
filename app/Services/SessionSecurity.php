<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SessionSecurity
{
    /**
     * Bind the account to the current browser session and drop every other
     * session of that user, so only one device can stay connected.
     */
    public function claim(User $user, Request $request): void
    {
        $sessionId = $request->session()->getId();

        $user->forceFill([
            'active_session_id' => $sessionId,
            'active_device' => $this->deviceLabel($request->userAgent()),
            'last_seen_at' => now(),
        ])->save();

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $sessionId)
            ->delete();
    }

    public function release(User $user, Request $request): void
    {
        if ($user->active_session_id === $request->session()->getId()) {
            $user->forceFill([
                'active_session_id' => null,
                'active_device' => null,
            ])->save();
        }
    }

    public function isCurrentDevice(User $user, Request $request): bool
    {
        if ($user->active_session_id === null) {
            return false;
        }

        return hash_equals($user->active_session_id, $request->session()->getId());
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
}
