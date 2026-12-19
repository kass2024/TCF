<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tests', function (Blueprint $table) {
            $table->json('scoring_weights')->nullable()->after('pass_score');
        });

        Schema::table('attempts', function (Blueprint $table) {
            $table->string('section', 4)->nullable()->index()->after('test_id');
            $table->unsignedSmallInteger('correct_count')->nullable()->after('total');
            $table->string('cefr', 32)->nullable()->after('correct_count');
            $table->string('nclc', 16)->nullable()->after('cefr');
            $table->json('task_grades')->nullable()->after('nclc');
            $table->string('grade_status', 20)->nullable()->index()->after('task_grades');
            $table->string('grading_source', 32)->nullable()->after('grade_status');
            $table->timestamp('completed_at')->nullable()->after('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            $table->dropIndex(['section']);
            $table->dropIndex(['grade_status']);
            $table->dropColumn([
                'section', 'correct_count', 'cefr', 'nclc', 'task_grades',
                'grade_status', 'grading_source', 'completed_at',
            ]);
        });

        Schema::table('tests', function (Blueprint $table) {
            $table->dropColumn('scoring_weights');
        });
    }
};
