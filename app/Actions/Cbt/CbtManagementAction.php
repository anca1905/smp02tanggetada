<?php

namespace App\Actions\Cbt;

use App\Models\AcademicYear;
use App\Models\CbtAttempt;
use App\Models\CbtExam;
use App\Models\CbtQuestion;
use App\Services\Cbt\CbtQuestionImportService;
use App\Services\Cbt\CbtScoringService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CbtManagementAction
{
    public function __construct(
        protected CbtScoringService $scoringService,
        protected CbtQuestionImportService $importService,
    ) {}

    /**
     * Create a new CBT exam schedule with auto-generated 6-char token if omitted.
     *
     * @param  array<string, mixed>  $data
     */
    public function createExam(array $data, ?int $defaultTeacherId = null): CbtExam
    {
        $activeYearId = AcademicYear::where('is_active', true)->value('id');
        $token = ! empty($data['token'])
            ? strtoupper(trim((string) $data['token']))
            : CbtExam::generateUniqueToken();

        $classroomId = ! empty($data['classroom_id']) ? (int) $data['classroom_id'] : null;
        $targetLevel = $classroomId ? 'KELAS' : (($data['target_level'] ?? '') ?: 'SEMUA');

        return CbtExam::create([
            'title' => $data['title'],
            'subject_id' => $data['subject_id'],
            'classroom_id' => $classroomId,
            'target_level' => $targetLevel,
            'teacher_id' => $data['teacher_id'] ?? $defaultTeacherId,
            'academic_year_id' => $activeYearId,
            'exam_type' => $data['exam_type'],
            'token' => $token,
            'duration_minutes' => (int) $data['duration_minutes'],
            'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? false),
            'shuffle_options' => (bool) ($data['shuffle_options'] ?? false),
            'max_tab_violations' => (int) ($data['max_tab_violations'] ?? 3),
            'show_result_to_student' => (bool) ($data['show_result_to_student'] ?? false),
            'status' => $data['status'] ?? 'draft',
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ]);
    }

    /**
     * Update an existing CBT exam schedule.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateExam(CbtExam $exam, array $data): CbtExam
    {
        $classroomId = ! empty($data['classroom_id']) ? (int) $data['classroom_id'] : null;
        $targetLevel = $classroomId ? 'KELAS' : (($data['target_level'] ?? '') ?: 'SEMUA');

        $exam->update([
            'title' => $data['title'],
            'subject_id' => $data['subject_id'],
            'classroom_id' => $classroomId,
            'target_level' => $targetLevel,
            'teacher_id' => array_key_exists('teacher_id', $data) ? $data['teacher_id'] : $exam->teacher_id,
            'exam_type' => $data['exam_type'],
            'token' => ! empty($data['token']) ? strtoupper(trim((string) $data['token'])) : $exam->token,
            'duration_minutes' => (int) $data['duration_minutes'],
            'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? false),
            'shuffle_options' => (bool) ($data['shuffle_options'] ?? false),
            'max_tab_violations' => (int) ($data['max_tab_violations'] ?? 3),
            'show_result_to_student' => (bool) ($data['show_result_to_student'] ?? false),
            'status' => $data['status'] ?? $exam->status,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ]);

        return $exam->fresh();
    }

    public function regenerateToken(CbtExam $exam): string
    {
        $token = CbtExam::generateUniqueToken();
        $exam->update(['token' => $token]);

        return $token;
    }

    public function updateStatus(CbtExam $exam, string $status): void
    {
        if (in_array($status, ['draft', 'active', 'finished'], true)) {
            $exam->update(['status' => $status]);
        }
    }

    /**
     * Store a manually created question for an exam.
     *
     * @param  array<string, mixed>  $data
     */
    public function storeQuestion(CbtExam $exam, array $data, ?UploadedFile $image = null): CbtQuestion
    {
        $nextNumber = (int) ($data['question_number'] ?? 0);
        if ($nextNumber <= 0) {
            $nextNumber = ((int) $exam->questions()->max('question_number')) + 1;
        }

        $normalized = $this->normalizeQuestionFormPayload($data);
        $imagePath = $image ? $image->store('cbt', 'public') : null;

        return $exam->questions()->create([
            'question_number' => $nextNumber,
            'question_type' => $normalized['question_type'],
            'question_text' => $normalized['question_text'],
            'image_path' => $imagePath,
            'options' => $normalized['options'],
            'answer_key' => $normalized['answer_key'],
            'weight' => $normalized['weight'],
        ]);
    }

    /**
     * Update an existing CBT question.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateQuestion(CbtQuestion $question, array $data, ?UploadedFile $image = null): CbtQuestion
    {
        $normalized = $this->normalizeQuestionFormPayload($data);
        $imagePath = $question->image_path;

        if (! empty($data['remove_image']) && $imagePath) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }

        if ($image) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $image->store('cbt', 'public');
        }

        $question->update([
            'question_number' => (int) ($data['question_number'] ?? $question->question_number),
            'question_type' => $normalized['question_type'],
            'question_text' => $normalized['question_text'],
            'image_path' => $imagePath,
            'options' => $normalized['options'],
            'answer_key' => $normalized['answer_key'],
            'weight' => $normalized['weight'],
        ]);

        return $question->fresh();
    }

    public function deleteQuestion(CbtQuestion $question): void
    {
        if ($question->image_path) {
            Storage::disk('public')->delete($question->image_path);
        }

        $question->delete();
    }

    /**
     * Import questions into an exam from CSV, Word (.docx), or plain text.
     *
     * @param  array<string, mixed>  $data
     */
    public function importQuestions(CbtExam $exam, array $data, ?UploadedFile $file = null): int
    {
        $replace = (bool) ($data['replace_existing'] ?? false);
        $startNumber = $replace ? 1 : (((int) $exam->questions()->max('question_number')) + 1);

        $parsed = [];
        if (($data['import_mode'] ?? 'file') === 'file' && $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            if ($ext === 'docx') {
                $parsed = $this->importService->parseDocxFile($file->getRealPath(), $startNumber);
            } else {
                $parsed = $this->importService->parseCsvFile($file->getRealPath(), $startNumber);
            }
        } elseif (! empty($data['plain_text'])) {
            $parsed = $this->importService->parsePlainText((string) $data['plain_text'], $startNumber);
        }

        if (count($parsed) === 0) {
            return 0;
        }

        DB::transaction(function () use ($exam, $parsed, $replace) {
            if ($replace) {
                foreach ($exam->questions as $old) {
                    $this->deleteQuestion($old);
                }
            }

            foreach ($parsed as $item) {
                $exam->questions()->create($item);
            }
        });

        return count($parsed);
    }

    public function unlockAttempt(CbtAttempt $attempt): void
    {
        if ($attempt->status === 'locked') {
            $attempt->update([
                'status' => 'in_progress',
                'tab_violations' => 0,
                'last_synced_at' => now(),
            ]);
        }
    }

    public function forceFinishAttempt(CbtAttempt $attempt): CbtAttempt
    {
        $this->scoringService->recalculateAndSaveAttempt($attempt);
        $attempt->update([
            'status' => 'submitted',
            'submitted_at' => now(),
            'last_synced_at' => now(),
        ]);

        return $attempt->fresh();
    }

    public function resetAttempt(CbtAttempt $attempt): void
    {
        $attempt->delete();
    }

    /**
     * Save manual essay scores for an attempt and recalculate final score.
     *
     * @param  array<string|int, mixed>  $scores
     */
    public function saveEssayScores(CbtAttempt $attempt, array $scores): CbtAttempt
    {
        $cleanScores = [];
        foreach ($scores as $qId => $score) {
            $cleanScores[(string) $qId] = max(0.0, (float) $score);
        }

        $attempt->update([
            'essay_scores' => $cleanScores,
        ]);

        return $this->scoringService->recalculateAndSaveAttempt($attempt);
    }

    /**
     * Convert submitted form fields into normalized question columns.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeQuestionFormPayload(array $data): array
    {
        $type = (string) $data['question_type'];
        $weight = max(0.5, (float) ($data['weight'] ?? 1));
        $options = null;
        $answerKey = null;

        if ($type === 'PG' || $type === 'PGK') {
            $rawOpts = $data['options_pg'] ?? [];
            $cleanOpts = [];
            foreach (['A', 'B', 'C', 'D', 'E'] as $code) {
                $text = trim((string) ($rawOpts[$code] ?? ''));
                if ($text !== '') {
                    $cleanOpts[] = ['code' => $code, 'text' => $text];
                }
            }
            $options = $cleanOpts;

            if ($type === 'PG') {
                $answerKey = strtoupper(trim((string) ($data['key_pg'] ?? 'A')));
            } else {
                $keys = array_values(array_unique(array_map(
                    fn ($v) => strtoupper(trim((string) $v)),
                    is_array($data['key_pgk'] ?? null) ? $data['key_pgk'] : []
                )));
                $answerKey = count($keys) > 0 ? $keys : ['A'];
            }
        } elseif ($type === 'BS') {
            $statements = $data['bs_statements'] ?? [];
            $keys = $data['bs_keys'] ?? [];
            $items = [];
            $keyMap = [];

            foreach ($statements as $idx => $stmt) {
                $stmtText = trim((string) $stmt);
                if ($stmtText === '') {
                    continue;
                }
                $id = 'p'.(count($items) + 1);
                $items[] = ['id' => $id, 'statement' => $stmtText];
                $keyMap[$id] = strtoupper(trim((string) ($keys[$idx] ?? 'B'))) === 'S' ? 'S' : 'B';
            }

            $options = ['items' => $items];
            $answerKey = $keyMap;
        } elseif ($type === 'MENJODOHKAN') {
            $premisesRaw = $data['match_premises'] ?? [];
            $responsesRaw = $data['match_responses'] ?? [];
            $premises = [];
            $responses = [];
            $keyMap = [];

            foreach ($premisesRaw as $idx => $prem) {
                $pText = trim((string) $prem);
                $rText = trim((string) ($responsesRaw[$idx] ?? ''));
                if ($pText === '' || $rText === '') {
                    continue;
                }
                $n = count($premises) + 1;
                $mId = 'm'.$n;
                $rId = 'r'.$n;
                $premises[] = ['id' => $mId, 'text' => $pText];
                $responses[] = ['id' => $rId, 'text' => $rText];
                $keyMap[$mId] = $rId;
            }

            $options = ['premises' => $premises, 'responses' => $responses];
            $answerKey = $keyMap;
        } else {
            $answerKey = trim((string) ($data['key_uraian'] ?? ''));
        }

        return [
            'question_type' => $type,
            'question_text' => trim((string) $data['question_text']),
            'options' => $options,
            'answer_key' => $answerKey,
            'weight' => $weight,
        ];
    }
}
