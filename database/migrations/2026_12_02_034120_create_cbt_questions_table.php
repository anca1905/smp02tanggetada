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
        Schema::create('cbt_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cbt_exam_id')->constrained('cbt_exams')->cascadeOnDelete();
            $table->unsignedInteger('question_number');
            $table->enum('question_type', ['PG', 'PGK', 'BS', 'MENJODOHKAN', 'URAIAN'])->default('PG');
            $table->longText('question_text');
            $table->string('image_path')->nullable();
            $table->json('options')->nullable();
            $table->json('answer_key')->nullable();
            $table->decimal('weight', 6, 2)->default(1.00);
            $table->timestamps();

            $table->index(['cbt_exam_id', 'question_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cbt_questions');
    }
};
