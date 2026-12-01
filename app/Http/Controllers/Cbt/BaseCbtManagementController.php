<?php

namespace App\Http\Controllers\Cbt;

use App\Actions\Cbt\CbtManagementAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cbt\ImportCbtQuestionsRequest;
use App\Http\Requests\Cbt\StoreCbtExamRequest;
use App\Http\Requests\Cbt\StoreCbtQuestionRequest;
use App\Models\CbtAttempt;
use App\Models\CbtExam;
use App\Models\CbtQuestion;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\Cbt\CbtQuestionImportService;
use App\Services\Cbt\CbtScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

abstract class BaseCbtManagementController extends Controller
{
    public function __construct(
        protected CbtManagementAction $managementAction,
        protected CbtScoringService $scoringService,
        protected CbtQuestionImportService $importService,
    ) {}

    abstract protected function routePrefix(): string;

    abstract protected function currentTeacherId(): ?int;

    abstract protected function authorizeExam(CbtExam $exam): void;

    public function index(): View
    {
        $teacherId = $this->currentTeacherId();

        $examsQuery = CbtExam::with(['subject', 'classroom', 'teacher'])
            ->withCount(['questions', 'attempts'])
            ->latest();

        if ($teacherId !== null) {
            $examsQuery->where('teacher_id', $teacherId);
        }

        $exams = $examsQuery->get();
        $subjects = Subject::orderBy('name')->get();
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $teachers = $teacherId === null ? Teacher::orderBy('name')->get() : collect();

        return view('cbt.manage.index', [
            'exams' => $exams,
            'subjects' => $subjects,
            'classrooms' => $classrooms,
            'teachers' => $teachers,
            'routePrefix' => $this->routePrefix(),
            'isTeacherPortal' => $teacherId !== null,
        ]);
    }

    public function store(StoreCbtExamRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if ($this->currentTeacherId() !== null) {
            $data['teacher_id'] = $this->currentTeacherId();
        }

        $exam = $this->managementAction->createExam($data, $this->currentTeacherId());

        return redirect()
            ->route($this->routePrefix().'.questions', $exam)
            ->with('success', 'Jadwal ujian "'.$exam->title.'" berhasil dibuat dengan token '.$exam->token.'. Silakan tambah atau import soal.');
    }

    public function update(StoreCbtExamRequest $request, CbtExam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);

        $data = $request->validated();
        if ($this->currentTeacherId() !== null) {
            $data['teacher_id'] = $this->currentTeacherId();
        }

        $this->managementAction->updateExam($exam, $data);

        return back()->with('success', 'Jadwal ujian berhasil diperbarui.');
    }

    public function destroy(CbtExam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);
        $exam->delete();

        return redirect()
            ->route($this->routePrefix().'.index')
            ->with('success', 'Jadwal ujian beserta seluruh soal & jawabannya telah dihapus.');
    }

    public function regenerateToken(CbtExam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);
        $token = $this->managementAction->regenerateToken($exam);

        return back()->with('success', 'Token ujian berhasil diperbarui menjadi: '.$token);
    }

    public function updateStatus(Request $request, CbtExam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);
        $status = (string) $request->input('status', 'draft');
        $this->managementAction->updateStatus($exam, $status);

        $label = match ($status) {
            'active' => 'AKTIF (Dibuka untuk siswa)',
            'finished' => 'SELESAI (Ditutup)',
            default => 'DRAFT (Nonaktif)',
        };

        return back()->with('success', 'Status ujian diubah menjadi '.$label.'.');
    }

    public function questions(CbtExam $exam): View
    {
        $this->authorizeExam($exam);
        $exam->load(['subject', 'classroom', 'teacher']);
        $questions = $exam->questions()->get();

        return view('cbt.manage.questions', [
            'exam' => $exam,
            'questions' => $questions,
            'routePrefix' => $this->routePrefix(),
        ]);
    }

    public function storeQuestion(StoreCbtQuestionRequest $request, CbtExam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);
        $this->managementAction->storeQuestion($exam, $request->validated(), $request->file('image'));

        return back()->with('success', 'Soal baru berhasil ditambahkan ke bank soal.');
    }

    public function updateQuestion(StoreCbtQuestionRequest $request, CbtExam $exam, CbtQuestion $question): RedirectResponse
    {
        $this->authorizeExam($exam);
        abort_unless((int) $question->cbt_exam_id === (int) $exam->id, 404);

        $this->managementAction->updateQuestion($question, $request->validated(), $request->file('image'));

        return back()->with('success', 'Soal nomor '.$question->question_number.' berhasil diperbarui.');
    }

    public function destroyQuestion(CbtExam $exam, CbtQuestion $question): RedirectResponse
    {
        $this->authorizeExam($exam);
        abort_unless((int) $question->cbt_exam_id === (int) $exam->id, 404);

        $this->managementAction->deleteQuestion($question);

        return back()->with('success', 'Soal berhasil dihapus.');
    }

    public function importQuestions(ImportCbtQuestionsRequest $request, CbtExam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);

        $count = $this->managementAction->importQuestions($exam, $request->validated(), $request->file('file'));
        if ($count === 0) {
            return back()->with('error', 'Tidak ada soal yang berhasil dibaca. Periksa format file CSV/Word (.docx) atau teks yang ditempel.');
        }

        return back()->with('success', $count.' soal berhasil diimport ke bank soal.');
    }

    public function downloadTemplate(): Response
    {
        $csv = $this->importService->generateCsvTemplate();

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-bank-soal-cbt.csv"',
        ]);
    }

    public function monitor(CbtExam $exam): View
    {
        $this->authorizeExam($exam);
        $exam->load(['subject', 'classroom', 'teacher']);
        $snapshot = $this->scoringService->buildMonitorSnapshot($exam);

        return view('cbt.manage.monitor', [
            'exam' => $exam,
            'snapshot' => $snapshot,
            'routePrefix' => $this->routePrefix(),
        ]);
    }

    public function monitorData(CbtExam $exam): JsonResponse
    {
        $this->authorizeExam($exam);
        $snapshot = $this->scoringService->buildMonitorSnapshot($exam);

        return response()->json($snapshot);
    }

    public function unlockAttempt(CbtExam $exam, CbtAttempt $attempt): RedirectResponse
    {
        $this->authorizeExam($exam);
        abort_unless((int) $attempt->cbt_exam_id === (int) $exam->id, 404);

        $this->managementAction->unlockAttempt($attempt);

        return back()->with('success', 'Kunci ujian siswa berhasil dibuka. Siswa dapat melanjutkan pengerjaan.');
    }

    public function forceFinishAttempt(CbtExam $exam, CbtAttempt $attempt): RedirectResponse
    {
        $this->authorizeExam($exam);
        abort_unless((int) $attempt->cbt_exam_id === (int) $exam->id, 404);

        $this->managementAction->forceFinishAttempt($attempt);

        return back()->with('success', 'Ujian siswa telah diselesaikan dan nilainya dihitung.');
    }

    public function resetAttempt(CbtExam $exam, CbtAttempt $attempt): RedirectResponse
    {
        $this->authorizeExam($exam);
        abort_unless((int) $attempt->cbt_exam_id === (int) $exam->id, 404);

        $this->managementAction->resetAttempt($attempt);

        return back()->with('success', 'Riwayat ujian siswa direset. Siswa dapat mengulang dari awal.');
    }

    public function results(CbtExam $exam): View
    {
        $this->authorizeExam($exam);
        $exam->load(['subject', 'classroom', 'teacher']);
        $questions = $exam->questions()->get();
        $essayQuestions = $questions->where('question_type', 'URAIAN')->values();
        $attempts = $exam->attempts()->with('student.classroom')->orderByDesc('final_score')->get();
        $analysis = $this->scoringService->analyzeQuestions($exam);

        return view('cbt.manage.results', [
            'exam' => $exam,
            'questions' => $questions,
            'essayQuestions' => $essayQuestions,
            'attempts' => $attempts,
            'analysis' => $analysis,
            'routePrefix' => $this->routePrefix(),
        ]);
    }

    public function saveEssayScores(Request $request, CbtExam $exam, CbtAttempt $attempt): RedirectResponse
    {
        $this->authorizeExam($exam);
        abort_unless((int) $attempt->cbt_exam_id === (int) $exam->id, 404);

        $scores = $request->input('essay_scores', []);
        $this->managementAction->saveEssayScores($attempt, is_array($scores) ? $scores : []);

        return back()->with('success', 'Nilai uraian siswa berhasil disimpan dan nilai akhir diperbarui.');
    }

    public function syncGrades(CbtExam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);
        $count = $this->scoringService->syncScoresToStudentGrades($exam);

        return back()->with('success', $count.' nilai siswa yang sudah submit berhasil disinkronkan ke Nilai Akademik.');
    }

    public function exportResultsCsv(CbtExam $exam): Response
    {
        $this->authorizeExam($exam);
        $exam->load('subject');
        $attempts = $exam->attempts()->with('student.classroom')->orderByDesc('final_score')->get();

        $bom = "\xEF\xBB\xBF";
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['NIS', 'NISN', 'Nama Siswa', 'Kelas', 'Status', 'Pelanggaran Tab', 'Nilai Objektif', 'Nilai Akhir', 'Waktu Submit']);

        foreach ($attempts as $attempt) {
            fputcsv($handle, [
                $attempt->student->nis ?? '-',
                $attempt->student->nisn ?? '-',
                $attempt->student->student_name ?? '-',
                $attempt->student->classroom->name ?? '-',
                $attempt->status,
                $attempt->tab_violations,
                $attempt->objective_score,
                $attempt->final_score,
                $attempt->submitted_at?->format('Y-m-d H:i:s') ?? '-',
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $filename = 'rekap-nilai-cbt-'.str($exam->title)->slug().'.csv';

        return response($bom.$csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
