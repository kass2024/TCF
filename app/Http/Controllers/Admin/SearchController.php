<?php

namespace App\Http\Controllers\Admin;

use App\Models\Enrollment;
use App\Models\Test;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Live search used by the administration top bar.
 * Returns a few matches per group: clients, payments and test series.
 */
class SearchController
{
    public function __invoke(Request $request): JsonResponse
    {
        $term = $request->string('q')->trim()->limit(100, '')->toString();
        if (mb_strlen($term) < 2) {
            return response()->json(['groups' => []]);
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $clients = User::where('role', 'student')
            ->where(fn ($users) => $users->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like))
            ->latest('id')->limit(5)->get(['id', 'name', 'email'])
            ->map(fn (User $user) => [
                'title' => $user->name,
                'meta' => $user->email,
                'icon' => 'user-round',
                'url' => route('admin.customers', ['q' => $user->email]),
            ]);

        $payments = Enrollment::whereNotNull('payment_provider')->with(['user:id,name,email', 'plan:id,name'])
            ->where(fn ($matches) => $matches->where('provider_reference', 'like', $like)
                ->orWhere('dodo_checkout_session_id', 'like', $like)
                ->orWhere('stripe_checkout_session_id', 'like', $like)
                ->orWhere('stripe_payment_intent_id', 'like', $like)
                ->orWhereHas('user', fn ($user) => $user->where('email', 'like', $like)->orWhere('name', 'like', $like)))
            ->latest('id')->limit(5)->get()
            ->map(fn (Enrollment $payment) => [
                'title' => ($payment->user?->name ?? 'Client').' · '.Enrollment::formatMoney(
                    $payment->payment_amount_minor ?? $payment->amount_cents,
                    $payment->payment_currency ?? $payment->currency
                ),
                'meta' => (Enrollment::PAYMENT_STATUSES[$payment->payment_status] ?? 'À vérifier').' · '.($payment->plan?->name ?? '—'),
                'icon' => 'receipt-text',
                'url' => route('admin.payments.transactions', ['q' => $payment->paymentReference() ?? $payment->user?->email]),
            ]);

        $tests = Test::where(fn ($query) => $query->where('title', 'like', $like)
                ->when(ctype_digit($term), fn ($matching) => $matching->orWhere('pcloud_quiz_id', (int) $term)))
            ->orderByDesc('published')->orderBy('sort')->limit(6)->get(['id', 'title', 'skill', 'published'])
            ->map(fn (Test $test) => [
                'title' => $test->title,
                'meta' => $test->skillLabel().' · '.($test->published ? 'Publié' : 'Brouillon'),
                'icon' => $test->skill === 'listening' ? 'headphones' : 'book-open',
                'url' => route('admin.tests.editor', $test),
            ]);

        return response()->json(['groups' => array_values(array_filter([
            ['label' => 'Clients', 'items' => $clients],
            ['label' => 'Paiements', 'items' => $payments],
            ['label' => 'Séries de tests', 'items' => $tests],
        ], fn (array $group) => $group['items']->isNotEmpty()))]);
    }
}
