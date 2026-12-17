<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tests', function (Blueprint $table) {
            $table->boolean('restricted_to_plans')->default(false);
        });

        Schema::create('plan_test', function (Blueprint $table) {
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_id')->constrained()->cascadeOnDelete();
            $table->primary(['test_id', 'plan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_test');
        Schema::table('tests', function (Blueprint $table) {
            $table->dropColumn('restricted_to_plans');
        });
    }
};
