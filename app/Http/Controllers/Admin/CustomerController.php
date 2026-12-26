<?php

namespace App\Http\Controllers\Admin;

use App\Models\Attempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            ->withExists('referralReceived as has_referrer')
            ->when($search !== '', fn (Builder $users) => $users->where(fn (Builder $matches) => $matches
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('phone', 'like', '%'.$search.'%')))
            ->when($access === 'active', fn (Builder $users) => $users->whereHas('enrollments', fn (Builder $enrollments) => $enrollments->active()))
            ->when($access === 'inactive', fn (Builder $users) => $users->whereDoesntHave('enrollments', fn (Builder $enrollments) => $enrollments->active()))
            ->when($access === 'disabled', fn (Builder $users) => $users->whereNotNull('disabled_at'))
            ->latest()->latest('id');

        return view('admin.customers', [
            'title' => 'Clients',
            'customers' => $customers->paginate(25)->withQueryString(),
            'access' => $access,
            'search' => $search,
        ]);
    }

    public function update(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->role === 'student', 404);

        $action = $request->validate([
            'action' => ['required', 'in:disable,enable'],
        ])['action'];

        if ($action === 'disable') {
            $customer->forceFill([
                'disabled_at' => $customer->disabled_at ?? now(),
                'active_session_id' => null,
                'active_device' => null,
            ])->save();

            DB::table(config('session.table', 'sessions'))->where('user_id', $customer->id)->delete();
            $customer->devices()->delete();

            return back()->with('status', 'Compte désactivé.');
        }

        $customer->forceFill(['disabled_at' => null])->save();

        return back()->with('status', 'Compte réactivé.');
    }

    public function destroy(User $customer): RedirectResponse
    {
        abort_unless($customer->role === 'student', 404);

        if ($customer->hasActivePaidAccess()) {
            return back()->withErrors([
                'customer' => 'Suppression impossible : ce compte possède un forfait payé encore actif.',
            ]);
        }

        DB::transaction(function () use ($customer): void {
            DB::table(config('session.table', 'sessions'))->where('user_id', $customer->id)->delete();
            $customer->delete();
        });

        return back()->with('status', 'Compte supprimé.');
    }
}
