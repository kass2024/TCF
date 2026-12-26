<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('referral_settings', 'tree_enabled')) {
            Schema::table('referral_settings', function (Blueprint $table): void {
                $table->boolean('tree_enabled')->default(true)->after('first_purchase_only');
                $table->unsignedInteger('tree_depth')->default(5)->after('tree_enabled');
                $table->decimal('tree_percent', 5, 2)->default(5)->after('tree_depth');
            });
        }

        if (! Schema::hasColumn('referral_commissions', 'level')) {
            Schema::table('referral_commissions', function (Blueprint $table): void {
                $table->dropForeign(['enrollment_id']);
            });

            Schema::table('referral_commissions', function (Blueprint $table): void {
                $table->dropUnique(['enrollment_id']);
                $table->index('enrollment_id');
                $table->unsignedSmallInteger('level')->default(1)->after('referral_id');
                $table->unique(['enrollment_id', 'referrer_id']);
            });

            Schema::table('referral_commissions', function (Blueprint $table): void {
                $table->foreign('enrollment_id')->references('id')->on('enrollments')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('referral_commissions', 'level')) {
            Schema::table('referral_commissions', function (Blueprint $table): void {
                $table->dropForeign(['enrollment_id']);
            });

            Schema::table('referral_commissions', function (Blueprint $table): void {
                $table->dropUnique(['enrollment_id', 'referrer_id']);
                $table->dropIndex(['enrollment_id']);
                $table->dropColumn('level');
                $table->unique('enrollment_id');
            });

            Schema::table('referral_commissions', function (Blueprint $table): void {
                $table->foreign('enrollment_id')->references('id')->on('enrollments')->cascadeOnDelete();
            });
        }

        if (Schema::hasColumn('referral_settings', 'tree_enabled')) {
            Schema::table('referral_settings', function (Blueprint $table): void {
                $table->dropColumn(['tree_enabled', 'tree_depth', 'tree_percent']);
            });
        }
    }
};
