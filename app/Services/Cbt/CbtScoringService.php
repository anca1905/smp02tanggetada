<?php

namespace App\Services\Cbt;

use App\Models\CbtAttempt;
use App\Models\CbtExam;
use App\Models\CbtQuestion;
use App\Models\StudentGrade;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CbtScoringService
{
    /**
     * Evaluate objective accuracy ratio (0.0 to 1.0) for a single question, or null for essay.
     */
    public function evaluateObjectiveRatio(CbtQuestion $question, mixed $answer): ?float
    {
        $type = $question->question_type;
        $key = $question->answer_key;

        if ($type === 'URAIAN') {
            return null;
        }

        if ($answer === null || $answer === '' || $answer === []) {
            return 0.0;
        }

        if ($type === 'PG') {
            $expected = strtoupper(trim((string) (is_array($key) ? ($key[0] ?? '') : $key)));
            $actual = strtoupper(trim((string) (is_array($answer) ? ($answer[0] ?? '') : $answer)));

            return ($expected !== '' && $actual === $expected) ? 1.0 : 0.0;
        }

        if ($type === 'PGK') {
            $expectedList = collect(is_array($key) ? $key : [$key])
                ->map(fn ($item) => strtoupper(trim((string) $item)))
                ->filter()
                ->unique()
                ->values();

            if ($expectedList->isEmpty()) {
                return 0.0;
            }

            $selectedList = collect(is_array($answer) ? $answer : [$answer])
                ->map(fn ($item) => strtoupper(trim((string) $item)))
                ->filter()
                ->unique()
                ->values();

            $correctCount = $selectedList->intersect($expectedList)->count();
            $wrongCount = $selectedList->diff($expectedList)->count();

            $ratio = ($correctCount - $wrongCount) / $expectedList->count();

            return max(0.0, min(1.0, $ratio));
        }

        if ($type === 'BS') {
            $items = $question->options['items'] ?? $question->options ?? [];
            $expectedMap = is_array($key) ? $key : [];
            $actualMap = is_array($answer) ? $answer : [];

            if (! is_array($items) || count($items) === 0) {
                return 0.0;
            }

            $matched = 0;
            foreach ($items as $item) {
                $id = (string) ($item['id'] ?? '');
                if ($id === '') {
                    continue;
                }

                $exp = strtoupper(trim((string) ($expectedMap[$id] ?? '')));
                $act = strtoupper(trim((string) ($actualMap[$id] ?? '')));
                if ($exp !== '' && $act === $exp) {
                    $matched++;
                }
            }

            return $matched / count($items);
        }

        if ($type === 'MENJODOHKAN') {
            $premises = $question->options['premises'] ?? [];
            $expectedMap = is_array($key) ? $key : [];
            $actualMap = is_array($answer) ? $answer : [];

            if (! is_array($premises) || count($premises) === 0) {
                return 0.0;
            }

            $matched = 0;
            foreach ($premises as $premise) {
                $id = (string) ($premise['id'] ?? '');
                if ($id === '') {
                    continue;
                }

                $exp = trim((string) ($expectedMap[$id] ?? ''));
                $act = trim((string) ($actualMap[$id] ?? ''));
                if ($exp !== '' && $act === $exp) {
                    $matched++;
                }
            }

            return $matched / count($premises);
        }

        return 0.0;
    }

    /**
     * Compute normalized 0-100 scores for a student attempt.
     *
     * @param  Collection<int, CbtQuestion>  $questions
     * @return array{objective_score: float, final_score: float, essay_points: float, total_weight: float}
     */
    public function calculateAttemptScores(CbtAttempt $attempt, Collection $questions): array
    {
        $answers = $attempt->answers ?? [];
        $essayScores = $attempt->essay_scores ?? [];

        $totalWeight = 0.0;
        $objectivePoints = 0.0;
        $essayPoints = 0.0;

        foreach ($questions as $question) {
            $weight = max(0.01, (float) $question->weight);
            $totalWeight += $weight;

            $qKey = (string) $question->id;
            $studentAnswer = $answers[$qKey] ?? null;

            if ($question->question_type === 'URAIAN') {
                $manualScore = (float) ($essayScores[$qKey] ?? 0);
                $essayPoints += max(0.0, min($weight, $manualScore));
            } else {
                $ratio = $this->evaluateObjectiveRatio($question, $studentAnswer) ?? 0.0;
                $objectivePoints += $ratio * $weight;
            }
        }

        if ($totalWeight <= 0) {
            return [
                'objective_score' => 0.0,
                'final_score' => 0.0,
                'essay_points' => 0.0,
                'total_weight' => 0.0,
            ];
        }

        $objectiveScore = round(($objectivePoints / $totalWeight) * 100, 2);
        $finalScore = round((($objectivePoints + $essayPoints) / $totalWeight) * 100, 2);

        return [
            'objective_score' => $objectiveScore,
            'final_score' => $finalScore,
            'essay_points' => round($essayPoints, 2),
            'total_weight' => round($totalWeight, 2),
        ];
    }

    /**
     * Recalculate and persist scores on an attempt.
     */
    public function recalculateAndSaveAttempt(CbtAttempt $attempt): CbtAttempt
    {
        $questions = $attempt->exam->questions()->get();
        $scores = $this->calculateAttemptScores($attempt, $questions);

        $attempt->update([
            'objective_score' => $scores['objective_score'],
            'final_score' => $scores['final_score'],
        ]);

        return $attempt->fresh();
    }

    /**
     * Build Proctor live monitor summary and participant rows.
     *
     * @return array{summary: array<string, int>, rows: array<int, array<string, mixed>>}
     */
    public function buildMonitorSnapshot(CbtExam $exam): array
    {
        $students = $exam->getEligibleStudents();
        $attempts = $exam->attempts()->get()->keyBy('student_id');
        $totalQuestions = $exam->questions()->count();

        $summary = [
            'total_eligible' => $students->count(),
            'in_progress' => 0,
            'locked' => 0,
            'submitted' => 0,
            'not_started' => 0,
        ];

        $rows = [];
        foreach ($students as $student) {
            $attempt = $attempts->get($student->id);
            $status = $attempt?->status ?? 'not_started';

            if (isset($summary[$status])) {
                $summary[$status]++;
            }

            $answeredCount = 0;
            if ($attempt && is_array($attempt->answers)) {
                foreach ($attempt->answers as $val) {
                    if ($this->hasAnswerValue($val)) {
                        $answeredCount++;
                    }
                }
            }

            $rows[] = [
                'student_id' => $student->id,
                'attempt_id' => $attempt?->id,
                'nis' => $student->nis,
                'nisn' => $student->nisn,
                'student_name' => $student->student_name,
                'classroom' => $student->classroom?->name ?? '-',
                'status' => $status,
                'answered_count' => $answeredCount,
                'total_questions' => $totalQuestions,
                'remaining_seconds' => $attempt?->remaining_seconds ?? ($exam->duration_minutes * 60),
                'tab_violations' => $attempt?->tab_violations ?? 0,
                'final_score' => $attempt ? (float) $attempt->final_score : 0.0,
                'last_synced_at' => $attempt?->last_synced_at,
            ];
        }

        return [
            'summary' => $summary,
            'rows' => $rows,
        ];
    }

    /**
     * Build item analysis rows for each question in an exam.
     *
     * @return array<int, array<string, mixed>>
     */
    public function analyzeQuestions(CbtExam $exam): array
    {
        $questions = $exam->questions()->get();
        $submittedAttempts = $exam->attempts()->where('status', 'submitted')->get();
        $totalParticipants = $submittedAttempts->count();

        $rows = [];
        foreach ($questions as $question) {
            $answeredCount = 0;
            $correctCount = 0;
            $qKey = (string) $question->id;

            foreach ($submittedAttempts as $attempt) {
                $ans = ($attempt->answers ?? [])[$qKey] ?? null;
                if ($this->hasAnswerValue($ans)) {
                    $answeredCount++;
                }

                if ($question->question_type !== 'URAIAN') {
                    $ratio = $this->evaluateObjectiveRatio($question, $ans) ?? 0.0;
                    if ($ratio >= 0.99) {
                        $correctCount++;
                    }
                }
            }

            $correctPercent = $totalParticipants > 0
                ? round(($correctCount / $totalParticipants) * 100, 1)
                : 0.0;

            if ($question->question_type === 'URAIAN') {
                $difficulty = 'Manual';
            } elseif ($totalParticipants === 0) {
                $difficulty = 'Belum Ada Data';
            } elseif ($correctPercent >= 70) {
                $difficulty = 'Mudah';
            } elseif ($correctPercent >= 30) {
                $difficulty = 'Sedang';
            } else {
                $difficulty = 'Sukar';
            }

            $rows[] = [
                'question_id' => $question->id,
                'question_number' => $question->question_number,
                'question_type' => $question->question_type,
                'type_label' => $question->type_label,
                'weight' => (float) $question->weight,
                'total_participants' => $totalParticipants,
                'answered_count' => $answeredCount,
                'correct_count' => $correctCount,
                'correct_percent' => $correctPercent,
                'difficulty' => $difficulty,
                'excerpt' => mb_strimwidth(trim(strip_tags((string) $question->question_text)), 0, 90, '...'),
            ];
        }

        return $rows;
    }

    /**
     * Sync submitted CBT attempt scores into the SIMS student_grades table.
     */
    public function syncScoresToStudentGrades(CbtExam $exam): int
    {
        $submittedAttempts = $exam->attempts()
            ->where('status', 'submitted')
            ->get();

        $count = 0;
        DB::transaction(function () use ($exam, $submittedAttempts, &$count) {
            foreach ($submittedAttempts as $attempt) {
                StudentGrade::updateOrCreate(
                    [
                        'student_id' => $attempt->student_id,
                        'subject_id' => $exam->subject_id,
                        'type' => $exam->exam_type,
                        'description' => 'CBT: '.$exam->title,
                    ],
                    [
                        'score' => $attempt->final_score,
                    ]
                );

                $attempt->update(['synced_to_grade' => true]);
                $count++;
            }
        });

        return $count;
    }

    protected function hasAnswerValue(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->hasAnswerValue($item)) {
                    return true;
                }
            }

            return false;
        }

        return trim((string) $value) !== '';
    }
}
