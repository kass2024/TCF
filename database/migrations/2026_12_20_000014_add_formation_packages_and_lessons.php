<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedSmallInteger('lessons_count')->nullable()->after('usage_limit');
            $table->unsignedSmallInteger('lesson_minutes')->nullable()->after('lessons_count');
            $table->text('description')->nullable()->after('lesson_minutes');
            $table->boolean('popular')->default(false)->after('description');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->unsignedSmallInteger('lessons_total')->nullable()->after('expires_at');
            $table->unsignedSmallInteger('lessons_remaining')->nullable()->after('lessons_total');
            $table->unsignedSmallInteger('lesson_minutes')->nullable()->after('lessons_remaining');
        });

        Schema::create('lesson_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['enrollment_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        $legacySessions = [
            'essentiel' => 5,
            'standard' => 8,
            'premium' => 8,
            'platinum' => 10,
        ];

        DB::table('plans')->where('group_key', 'formations')->orderBy('id')->get()
            ->each(function ($plan) use ($legacySessions): void {
                $sessions = $legacySessions[$plan->slug] ?? 4;
                DB::table('enrollments')
                    ->where('plan_id', $plan->id)
                    ->whereNull('lessons_total')
                    ->update([
                        'lessons_total' => $sessions,
                        'lessons_remaining' => $sessions,
                        'lesson_minutes' => 60,
                    ]);
            });

        $defaults = [
            [
                'slug' => 'essentiel',
                'name' => 'Essentiel',
                'price_cents' => 9999,
                'duration_days' => 30,
                'lessons_count' => 4,
                'lesson_minutes' => 60,
                'description' => 'Pour découvrir le format du TCF Canada et travailler l’oral et l’écrit avec un professeur.',
                'features' => [
                    '4 cours particuliers de 60 minutes',
                    'Valable 30 jours',
                    'Pratique personnalisée de l’expression orale et écrite',
                    'Corrections et retours du professeur',
                ],
                'popular' => false,
                'sort' => 0,
            ],
            [
                'slug' => 'progression',
                'name' => 'Progression',
                'price_cents' => 17999,
                'duration_days' => 60,
                'lessons_count' => 8,
                'lesson_minutes' => 60,
                'description' => 'Un accompagnement complet pour progresser sur les quatre épreuves du TCF Canada.',
                'features' => [
                    '8 cours particuliers de 60 minutes',
                    'Valable 60 jours',
                    'Pratique personnalisée de l’expression orale et écrite',
                    'Corrections détaillées et retours du professeur',
                ],
                'popular' => true,
                'sort' => 1,
            ],
            [
                'slug' => 'intensif',
                'name' => 'Intensif',
                'price_cents' => 24999,
                'duration_days' => 90,
                'lessons_count' => 12,
                'lesson_minutes' => 60,
                'description' => 'Préparation intensive et suivi rapproché jusqu’à votre objectif NCLC.',
                'features' => [
                    '12 cours particuliers de 60 minutes',
                    'Valable 90 jours',
                    'Préparation personnalisée à l’examen',
                    'Corrections détaillées et suivi de progression',
                ],
                'popular' => false,
                'sort' => 2,
            ],
        ];

        if (DB::table('plans')->exists()) {
            foreach ($defaults as $default) {
                $now = now();
                $existing = DB::table('plans')->where('slug', $default['slug'])->first();
                $payload = [
                    'name' => $default['name'],
                    'group_key' => 'formations',
                    'price_cents' => $default['price_cents'],
                    'currency' => 'cad',
                    'duration_days' => $default['duration_days'],
                    'duration_label' => $default['duration_days'].' jours',
                    'usage_limit' => null,
                    'lessons_count' => $default['lessons_count'],
                    'lesson_minutes' => $default['lesson_minutes'],
                    'description' => $default['description'],
                    'features' => json_encode($default['features'], JSON_UNESCAPED_UNICODE),
                    'popular' => $default['popular'],
                    'active' => true,
                    'sort' => $default['sort'],
                    'updated_at' => $now,
                ];

                if ($existing) {
                    DB::table('plans')->where('id', $existing->id)->update($payload);
                } else {
                    DB::table('plans')->insert([
                        ...$payload,
                        'slug' => $default['slug'],
                        'created_at' => $now,
                    ]);
                }
            }

            DB::table('plans')
                ->where('group_key', 'formations')
                ->whereNotIn('slug', ['essentiel', 'progression', 'intensif'])
                ->update(['active' => false]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_sessions');

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn(['lessons_total', 'lessons_remaining', 'lesson_minutes']);
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['lessons_count', 'lesson_minutes', 'description', 'popular']);
        });
    }
};
