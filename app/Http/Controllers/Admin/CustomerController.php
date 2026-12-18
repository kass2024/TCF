<?php

namespace App\Http\Controllers\Admin;

use App\Models\Attempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->limit(100, '')->toString();
        $access = $request->string('access')->toString();

        $customers = User::where('role', 'student')
            ->with(['enrollments' => fn ($enrollments) => $enrollments->active()
                ->with('plan')->latest('starts_at')->latest('id')])
            ->withCount([
                'enrollments as confirmed_payments_count' => fn (Builder $enrollments) => $enrollments
                    ->whereNotNull('payment_provider')->whereIn('payment_status', ['paid', 'partially_refunded']),
                'attempts as completed_tests_count' => fn (Builder $attempts) => $attempts
                    ->where('status', Attempt::STATUS_SUBMITTED),
            ])
            ->when($search !== '', fn (Builder $users) => $users->where(fn (Builder $matches) => $matches
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('phone', 'like', '%'.$search.'%')))
            ->when($access === 'active', fn (Builder $users) => $users->whereHas('enrollments', fn (Builder $enrollments) => $enrollments->active()))
            ->when($access === 'inactive', fn (Builder $users) => $users->whereDoesntHave('enrollments', fn (Builder $enrollments) => $enrollments->active()))
            ->latest()->latest('id');

        return view('admin.customers', [
            'title' => 'Clients',
            'customers' => $customers->paginate(25)->withQueryString(),
            'access' => $access,
            'search' => $search,
        ]);
    }
}
