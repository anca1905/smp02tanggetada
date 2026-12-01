<?php

namespace App\Actions\Cbt;

use App\Models\CbtAttempt;
use App\Models\CbtExam;
use App\Models\Student;
use App\Services\Cbt\CbtScoringService;
use InvalidArgumentException;

class StudentCbtAction
{
    public function __construct(
        protected CbtScoringService $scoringService,
    ) {}

    /**
     * Validate a 6-char exam token for a specific student.
     */
    public function findActiveExamByToken(string $rawToken, Student $student): CbtExam
    {
        $token = strtoupper(trim($rawToken));

        $exam = CbtExam::with(['subject', 'classroom'])
            ->withCount('questions')
            ->where('token', $token)
            ->first();

        if (! $exam) {
            throw new InvalidArgumentException('Token ujian tidak ditemukan. Periksa kembali token dari pengawas/proktor.');
        }

        if ($exam->status !== 'active') {
            throw new InvalidArgumentException('Ujian dengan token ini belum dibuka atau sudah selesai.');
        }

        if ($exam->starts_at && now()->lt($exam->starts_at)) {
            throw new InvalidArgumentException('Sesi ujian belum dimulai sesuai jadwal.');
        }

        if ($exam->ends_at && now()->gt($exam->ends_at)) {
            throw new InvalidArgumentException('Batas waktu jadwal ujian telah berakhir.');
        }

        if (! $exam->isEligibleForStudent($student)) {
            throw new InvalidArgumentException('Token ujian ini bukan untuk kelas Anda ('.$exam->target_display.').');
        }

        if ($exam->questions_count < 1) {
            throw new InvalidArgumentException('Bank soal pada ujian ini masih kosong. Hubungi pengawas/guru.');
        }

        return $exam;
    }

    /**
     * Start a new CBT attempt or resume an existing one.
     */
    public function startOrResumeAttempt(CbtExam $exam, Student $student): CbtAttempt
    {
        $existing = CbtAttempt::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $questionIds = $exam->questions()->pluck('id')->all();
        if ($exam->shuffle_questions && count($questionIds) > 1) {
            shuffle($questionIds);
        }

        return CbtAttempt::create([
            'cbt_exam_id' => $exam->id,
            'student_id' => $student->id,
            'answers' => [],
            'doubtful' => [],
            'question_order' => $questionIds,
            'remaining_seconds' => $exam->duration_minutes * 60,
            'tab_violations' => 0,
            'status' => 'in_progress',
            'started_at' => now(),
            'last_synced_at' => now(),
        ]);
    }

    /**
     * Sync student answers, timer, and tab violations during exam.
     *
     * @param  array<string, mixed>  $payload
     */
    public function syncProgress(CbtAttempt $attempt, array $payload): CbtAttempt
    {
        if ($attempt->status !== 'in_progress') {
            return $attempt;
        }

        $answers = is_array($payload['answers'] ?? null) ? $payload['answers'] : ($attempt->answers ?? []);
        $doubtful = is_array($payload['doubtful'] ?? null) ? $payload['doubtful'] : ($attempt->doubtful ?? []);

        $remainingSeconds = isset($payload['remaining_seconds'])
            ? max(0, min((int) $attempt->remaining_seconds, (int) $payload['remaining_seconds']))
            : (int) $attempt->remaining_seconds;

        $violations = isset($payload['tab_violations'])
            ? max((int) $attempt->tab_violations, (int) $payload['tab_violations'])
            : (int) $attempt->tab_violations;

        $maxViolations = (int) ($attempt->exam->max_tab_violations ?? 0);
        $nextStatus = ($maxViolations > 0 && $violations >= $maxViolations)
            ? 'locked'
            : 'in_progress';

        $attempt->update([
            'answers' => $answers,
            'doubtful' => $doubtful,
            'remaining_seconds' => $remainingSeconds,
            'tab_violations' => $violations,
            'status' => $nextStatus,
            'last_synced_at' => now(),
        ]);

        if ($remainingSeconds <= 0 && $nextStatus === 'in_progress') {
            return $this->submitAttempt($attempt->fresh(), []);
        }

        return $attempt->fresh();
    }

    /**
     * Finalize and score a student CBT attempt.
     *
     * @param  array<string, mixed>  $payload
     */
    public function submitAttempt(CbtAttempt $attempt, array $payload = []): CbtAttempt
    {
        if ($attempt->status === 'submitted') {
            return $attempt;
        }

        $answers = is_array($payload['answers'] ?? null) ? $payload['answers'] : ($attempt->answers ?? []);
        $doubtful = is_array($payload['doubtful'] ?? null) ? $payload['doubtful'] : ($attempt->doubtful ?? []);
        $remainingSeconds = isset($payload['remaining_seconds'])
            ? max(0, (int) $payload['remaining_seconds'])
            : (int) $attempt->remaining_seconds;

        $attempt->update([
            'answers' => $answers,
            'doubtful' => $doubtful,
            'remaining_seconds' => $remainingSeconds,
            'status' => 'submitted',
            'submitted_at' => now(),
            'last_synced_at' => now(),
        ]);

        return $this->scoringService->recalculateAndSaveAttempt($attempt->fresh());
    }
}
