<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip', 64)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('device', 20)->default('desktop');
            $table->string('browser', 40)->default('Autre');
            $table->string('os', 40)->default('Autre');
            $table->string('country_code', 4)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('region', 120)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('isp', 160)->nullable();
            $table->text('referrer')->nullable();
            $table->string('referrer_host', 191)->nullable();
            $table->string('referrer_keyword', 191)->nullable();
            $table->text('landing_page')->nullable();
            $table->text('current_page')->nullable();
            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 160)->nullable();
            $table->string('utm_term', 160)->nullable();
            $table->string('utm_content', 160)->nullable();
            $table->unsignedInteger('visits_count')->default(1);
            $table->unsignedInteger('pageviews_count')->default(0);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index('last_seen_at');
            $table->index('country_code');
            $table->index('utm_source');
        });

        Schema::create('visitor_pageviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_id')->constrained('visitors')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('url')->nullable();
            $table->string('path', 500);
            $table->string('route_name', 160)->nullable();
            $table->text('referrer')->nullable();
            $table->string('referrer_host', 191)->nullable();
            $table->timestamp('visited_at')->index();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedTinyInteger('scroll_depth')->nullable();
            $table->timestamps();

            $table->index(['visitor_id', 'visited_at']);
            $table->index('path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_pageviews');
        Schema::dropIfExists('visitors');
    }
};
