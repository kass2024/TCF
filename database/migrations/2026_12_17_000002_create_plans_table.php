<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('group_key', 40);
            $table->unsignedInteger('price_cents');
            $table->string('currency', 3)->default('cad');
            $table->unsignedSmallInteger('duration_days')->default(30);
            $table->string('duration_label', 40)->nullable();
            $table->unsignedSmallInteger('usage_limit')->nullable();
            $table->json('features')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['group_key', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
