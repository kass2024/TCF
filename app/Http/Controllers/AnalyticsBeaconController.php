<?php

namespace App\Http\Controllers;

use App\Models\VisitorPageview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsBeaconController
{
    public function duration(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pageview_id' => ['required', 'integer'],
            'duration' => ['required', 'integer', 'between:0,86400'],
            'scroll' => ['nullable', 'integer', 'between:0,100'],
        ]);

        $pageview = VisitorPageview::find($data['pageview_id']);
        if ($pageview === null) {
            return response()->json(['ok' => false], 404);
        }

        $pageview->forceFill([
            'duration_seconds' => max((int) ($pageview->duration_seconds ?? 0), (int) $data['duration']),
            'scroll_depth' => max((int) ($pageview->scroll_depth ?? 0), (int) ($data['scroll'] ?? 0)),
        ])->save();

        return response()->json(['ok' => true]);
    }
}
