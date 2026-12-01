<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class CbtExam extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'subject_id',
        'classroom_id',
        'target_level',
        'teacher_id',
        'academic_year_id',
        'exam_type',
        'token',
        'duration_minutes',
        'shuffle_questions',
        'shuffle_options',
        'max_tab_violations',
        'show_result_to_student',
        'status',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'duration_minutes' => 'integer',
        'shuffle_questions' => 'boolean',
        'shuffle_options' => 'boolean',
        'max_tab_violations' => 'integer',
        'show_result_to_student' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(CbtQuestion::class)->orderBy('question_number');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(CbtAttempt::class);
    }

    /**
     * Generate a readable 6-character alphanumeric token without ambiguous chars.
     */
    public static function generateUniqueToken(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $token = '';
            for ($i = 0; $i < 6; $i++) {
                $token .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (self::where('token', $token)->exists());

        return $token;
    }

    /**
     * Check whether a student is eligible for this exam based on classroom or level.
     */
    public function isEligibleForStudent(Student $student): bool
    {
        if ($this->classroom_id) {
            return (int) $student->classroom_id === (int) $this->classroom_id;
        }

        $target = strtoupper(trim((string) $this->target_level));
        if ($target === '' || $target === 'SEMUA') {
            return true;
        }

        $classroom = $student->classroom;
        if (! $classroom) {
            return false;
        }

        $level = strtoupper(trim((string) $classroom->level));
        $name = strtoupper(trim((string) $classroom->name));

        return $level === $target || str_contains($name, $target);
    }

    /**
     * Query all active students targeted by this exam.
     *
     * @return Collection<int, Student>
     */
    public function getEligibleStudents(): Collection
    {
        $query = Student::query()
            ->with('classroom')
            ->where('student_status', 'Active')
            ->orderBy('student_name');

        if ($this->classroom_id) {
            return $query->where('classroom_id', $this->classroom_id)->get();
        }

        $target = strtoupper(trim((string) $this->target_level));
        if ($target === '' || $target === 'SEMUA') {
            return $query->get();
        }

        return $query->whereHas('classroom', function ($q) use ($target) {
            $q->where('level', $target)
                ->orWhere('name', 'like', '%'.$target.'%');
        })->get();
    }

    /**
     * Display label for target classroom or level.
     */
    public function getTargetDisplayAttribute(): string
    {
        if ($this->classroom) {
            return $this->classroom->name;
        }

        $target = strtoupper(trim((string) $this->target_level));
        if ($target === '' || $target === 'SEMUA') {
            return 'Semua Kelas';
        }

        return 'Tingkat '.$target;
    }
}
