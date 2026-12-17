<?php

namespace App\Http\Controllers\Admin;

use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnrollmentController
{
    public function index(Request $request): View
    {
        $query = Enrollment::with(['user', 'plan'])->latest();

        $status = $request->string('statut')->toString();
        if ($status !== '') {
            $query->where('status', $status);
        }

        $search = trim($request->string('q')->toString());
        if ($search !== '') {
            $query->whereHas('user', function ($query) use ($search) {
                $query->where('email', 'like', '%'.$search.'%')
                    ->orWhere('name', 'like', '%'.$search.'%');
            });
        }

        return view('admin.enrollments', [
            'title' => 'Inscriptions',
            'enrollments' => $query->paginate(20)->withQueryString(),
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function update(Request $request, Enrollment $enrollment, EnrollmentService $enrollments): RedirectResponse
    {
        $action = $request->validate([
            'action' => ['required', 'in:activate,cancel,refund'],
        ])['action'];

        match ($action) {
            'activate' => $enrollments->activate($enrollment),
            'cancel' => $enrollment->forceFill(['status' => Enrollment::STATUS_CANCELLED])->save(),
            'refund' => $enrollment->forceFill(['status' => Enrollment::STATUS_REFUNDED])->save(),
        };

        return back()->with('status', 'Inscription mise à jour.');
    }
}
