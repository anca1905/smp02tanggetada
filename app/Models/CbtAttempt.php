<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbtAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'cbt_exam_id',
        'student_id',
        'answers',
        'doubtful',
        'question_order',
        'remaining_seconds',
        'tab_violations',
        'status',
        'objective_score',
        'essay_scores',
        'final_score',
        'synced_to_grade',
        'started_at',
        'last_synced_at',
        'submitted_at',
    ];

    protected $casts = [
        'answers' => 'array',
        'doubtful' => 'array',
        'question_order' => 'array',
        'remaining_seconds' => 'integer',
        'tab_violations' => 'integer',
        'objective_score' => 'decimal:2',
        'essay_scores' => 'array',
        'final_score' => 'decimal:2',
        'synced_to_grade' => 'boolean',
        'started_at' => 'datetime',
        'last_synced_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(CbtExam::class, 'cbt_exam_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
