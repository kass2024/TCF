<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('session_id', 120)->unique();
            $table->string('device_label', 120)->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'last_seen_at']);
        });

        $now = now();
        $users = DB::table('users')->whereNotNull('active_session_id')->select([
            'id', 'active_session_id', 'active_device', 'last_seen_at',
        ])->get();

        foreach ($users as $user) {
            if (! is_string($user->active_session_id) || $user->active_session_id === '') {
                continue;
            }

            DB::table('user_devices')->insertOrIgnore([
                'user_id' => $user->id,
                'session_id' => $user->active_session_id,
                'device_label' => $user->active_device ?: 'Appareil connecté',
                'last_seen_at' => $user->last_seen_at ?: $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_devices');
    }
};
