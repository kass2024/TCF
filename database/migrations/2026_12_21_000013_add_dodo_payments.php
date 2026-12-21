<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->string('dodo_checkout_session_id')->nullable()->unique()->after('stripe_checkout_session_id');
        });

        Schema::create('dodo_events', function (Blueprint $table): void {
            $table->id();
            $table->string('webhook_id')->unique();
            $table->string('type', 80);
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dodo_events');

        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropUnique(['dodo_checkout_session_id']);
            $table->dropColumn('dodo_checkout_session_id');
        });
    }
};
