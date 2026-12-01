<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbtQuestion extends Model
{
    use HasFactory;

    public const TYPES = [
        'PG' => 'Pilihan Ganda',
        'PGK' => 'PG Kompleks',
        'BS' => 'Benar / Salah',
        'MENJODOHKAN' => 'Menjodohkan',
        'URAIAN' => 'Uraian',
    ];

    protected $fillable = [
        'cbt_exam_id',
        'question_number',
        'question_type',
        'question_text',
        'image_path',
        'options',
        'answer_key',
        'weight',
    ];

    protected $casts = [
        'question_number' => 'integer',
        'options' => 'array',
        'answer_key' => 'array',
        'weight' => 'decimal:2',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(CbtExam::class, 'cbt_exam_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return asset('storage/'.$this->image_path);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->question_type] ?? $this->question_type;
    }
}
