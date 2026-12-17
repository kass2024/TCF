<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->string('payment_provider', 16)->nullable()->index();
            $table->string('payment_status', 24)->nullable()->index();
            $table->string('payment_mode', 8)->nullable();
            $table->string('payment_currency', 3)->nullable();
            $table->unsignedBigInteger('payment_amount_minor')->nullable();
            $table->unsignedBigInteger('refunded_amount_minor')->default(0);
            $table->string('provider_reference')->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
        });

        Schema::table('attempts', function (Blueprint $table): void {
            $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();
        });

        DB::table('enrollments')
            ->where(fn ($query) => $query->whereNotNull('stripe_checkout_session_id')->orWhereNotNull('stripe_payment_intent_id'))
            ->update([
                'payment_provider' => 'stripe',
                'payment_status' => DB::raw("CASE WHEN stripe_payment_intent_id IS NOT NULL AND starts_at IS NOT NULL THEN 'paid' WHEN status = 'cancelled' THEN 'cancelled' ELSE 'pending' END"),
                'payment_mode' => DB::raw("CASE WHEN stripe_checkout_session_id LIKE 'cs_test_%' THEN 'test' WHEN stripe_checkout_session_id LIKE 'cs_live_%' THEN 'live' ELSE NULL END"),
                'payment_currency' => DB::raw('currency'),
                'payment_amount_minor' => DB::raw('amount_cents'),
                'paid_at' => DB::raw('CASE WHEN stripe_payment_intent_id IS NOT NULL THEN starts_at ELSE NULL END'),
            ]);
    }

    public function down(): void
    {
        Schema::table('attempts', fn (Blueprint $table) => $table->dropConstrainedForeignId('enrollment_id'));

        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropIndex(['payment_provider']);
            $table->dropIndex(['payment_status']);
            $table->dropUnique(['provider_reference']);
            $table->dropColumn(['payment_provider', 'payment_status', 'payment_mode', 'payment_currency', 'payment_amount_minor', 'refunded_amount_minor', 'provider_reference', 'paid_at']);
        });
    }
};
