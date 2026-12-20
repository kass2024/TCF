<?php

namespace App\Http\Controllers\Admin;

use App\Models\Visitor;
use App\Services\Analytics\VisitorAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController
{
    public function index(Request $request, VisitorAnalyticsService $analytics): View
    {
        $days = (int) $request->query('period', 7);
        $data = $analytics->overview($days);

        return view('admin.analytics.index', [
            'title' => 'Analytique',
            'data' => $data,
        ]);
    }

    public function visitor(Visitor $visitor): View
    {
        $visitor->load(['user', 'pageviews' => fn ($query) => $query->limit(200)]);

        return view('admin.analytics.visitor', [
            'title' => 'Visiteur — '.$visitor->displayName(),
            'visitor' => $visitor,
        ]);
    }
}
