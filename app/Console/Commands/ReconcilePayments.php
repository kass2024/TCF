<?php

namespace App\Console\Commands;

use App\Models\Enrollment;
use App\Services\Payments\PaymentReconciler;
use Illuminate\Console\Command;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Check recently pending payment transactions with their providers';

    public function handle(PaymentReconciler $payments): int
    {
        Enrollment::where('payment_status', 'pending')->where('created_at', '>=', now()->subDays(2))
            ->where(fn ($query) => $query->whereNotNull('stripe_checkout_session_id')->orWhereNotNull('dodo_checkout_session_id')->orWhereNotNull('provider_reference'))
            ->chunkById(25, fn ($batch) => $batch->each(fn (Enrollment $payment) => $payments->refresh($payment)));

        return self::SUCCESS;
    }
}
