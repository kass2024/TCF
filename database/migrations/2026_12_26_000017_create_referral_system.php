<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 20)->nullable()->after('role');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->unique('referral_code');
        });

        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $used = [];
        DB::table('users')->select('id')->orderBy('id')->chunkById(200, function ($users) use ($alphabet, &$used): void {
            foreach ($users as $user) {
                do {
                    $code = '';
                    for ($i = 0; $i < 8; $i++) {
                        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                    }
                } while (isset($used[$code]));

                $used[$code] = true;
                DB::table('users')->where('id', $user->id)->update(['referral_code' => $code]);
            }
        });

        Schema::create('referral_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(true);
            $table->decimal('commission_percent', 5, 2)->default(20);
            $table->boolean('first_purchase_only')->default(true);
            $table->unsignedInteger('hold_days')->default(14);
            $table->unsignedInteger('cookie_days')->default(30);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('status', 20)->default('pending');
            $table->timestamp('qualified_at')->nullable();
            $table->timestamps();

            $table->index(['referrer_id', 'status']);
        });

        Schema::create('referral_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referral_id')->nullable()->constrained('referrals')->nullOnDelete();
            $table->string('code', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('visitor_uuid', 64)->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('landing_path', 490)->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamps();

            $table->index(['code', 'created_at']);
            $table->index('visitor_uuid');
        });

        Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_id')->constrained('referrals')->cascadeOnDelete();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('enrollment_id')->unique()->constrained('enrollments')->cascadeOnDelete();
            $table->unsignedBigInteger('base_amount_minor')->default(0);
            $table->unsignedBigInteger('amount_minor')->default(0);
            $table->string('currency', 8)->default('cad');
            $table->decimal('commission_percent', 5, 2)->default(20);
            $table->string('status', 20)->default('pending');
            $table->timestamp('available_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['referrer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_commissions');
        Schema::dropIfExists('referral_clicks');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('referral_settings');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['referral_code']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('referral_code');
        });
    }
};
