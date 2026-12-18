<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tests', function (Blueprint $table) {
            $table->unsignedBigInteger('pcloud_quiz_id')->nullable()->unique();
            $table->foreignId('revision_of_id')->nullable()->constrained('tests')->nullOnDelete();
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->string('audio')->nullable();
            $table->boolean('available')->default(true);
            $table->json('source')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn(['audio', 'available', 'source']));
        Schema::table('tests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('revision_of_id');
            $table->dropUnique(['pcloud_quiz_id']);
            $table->dropColumn('pcloud_quiz_id');
        });
    }
};
