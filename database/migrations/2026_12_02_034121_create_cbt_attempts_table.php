<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cbt_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cbt_exam_id')->constrained('cbt_exams')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->json('answers')->nullable();
            $table->json('doubtful')->nullable();
            $table->json('question_order')->nullable();
            $table->unsignedInteger('remaining_seconds')->default(0);
            $table->unsignedInteger('tab_violations')->default(0);
            $table->enum('status', ['in_progress', 'locked', 'submitted'])->default('in_progress');
            $table->decimal('objective_score', 6, 2)->default(0);
            $table->json('essay_scores')->nullable();
            $table->decimal('final_score', 6, 2)->default(0);
            $table->boolean('synced_to_grade')->default(false);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['cbt_exam_id', 'student_id']);
            $table->index(['cbt_exam_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cbt_attempts');
    }
};
