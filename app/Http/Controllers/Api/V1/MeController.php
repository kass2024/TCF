<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $enrollment = $user->activeEnrollment();

        return response()->json([
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'active_device' => $user->active_device,
                    'last_seen_at' => $user->last_seen_at?->toIso8601String(),
                ],
                'access' => $user->hasPlatformAccess(),
                'enrollment' => $enrollment === null ? null : [
                    'plan' => $enrollment->plan->name,
                    'status' => $enrollment->effectiveStatus(),
                    'starts_at' => $enrollment->starts_at?->toIso8601String(),
                    'expires_at' => $enrollment->expires_at?->toIso8601String(),
                    'days_left' => $enrollment->expires_at === null ? null : (int) max(0, now()->diffInDays($enrollment->expires_at)),
                ],
            ],
        ]);
    }
}
