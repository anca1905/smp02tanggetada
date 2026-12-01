<?php

namespace App\Http\Controllers\Student;

use App\Actions\Cbt\StudentCbtAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cbt\CbtPortalLoginRequest;
use App\Models\CbtAttempt;
use App\Models\CbtExam;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use InvalidArgumentException;

class CbtController extends Controller
{
    public function __construct(
        protected StudentCbtAction $studentCbtAction,
    ) {}

    /**
     * Public/Student CBT Portal (/cbt).
     * Shows login+token form for guests, or active exams + token form for logged-in students.
     */
    public function portal(): View
    {
        $student = Auth::guard('student')->user();
        $activeExams = collect();
        $attemptsByExam = collect();

        if ($student instanceof Student) {
            $student->load('classroom');
            $activeExams = CbtExam::with(['subject', 'classroom'])
                ->withCount('questions')
                ->where('status', 'active')
                ->latest()
                ->get()
                ->filter(fn (CbtExam $exam) => $exam->isEligibleForStudent($student))
                ->values();

            $attemptsByExam = CbtAttempt::where('student_id', $student->id)
                ->get()
                ->keyBy('cbt_exam_id');
        }

        return view('cbt.student.portal', compact('student', 'activeExams', 'attemptsByExam'));
    }

    /**
     * Student portal inside Ruang Belajar (/student/cbt).
     */
    public function studentIndex(): View
    {
        $student = Auth::guard('student')->user();
        abort_unless($student instanceof Student, 403);
        $student->load('classroom');

        $activeExams = CbtExam::with(['subject', 'classroom'])
            ->withCount('questions')
            ->where('status', 'active')
            ->latest()
            ->get()
            ->filter(fn (CbtExam $exam) => $exam->isEligibleForStudent($student))
            ->values();

        $attemptsByExam = CbtAttempt::where('student_id', $student->id)
            ->get()
            ->keyBy('cbt_exam_id');

        return view('student.cbt.index', compact('student', 'activeExams', 'attemptsByExam'));
    }

    /**
     * Authenticate student with NIS/NISN + Password + 6-char Exam Token.
     */
    public function enter(CbtPortalLoginRequest $request): RedirectResponse
    {
        $identity = trim((string) $request->validated('identity'));
        $password = (string) $request->validated('password');
        $token = (string) $request->validated('token');

        $student = Student::with('classroom')
            ->where('nis', $identity)
            ->orWhere('nisn', $identity)
            ->first();

        if (! $student || ! Hash::check($password, $student->password)) {
            return back()
                ->withInput($request->only('identity', 'token'))
                ->withErrors(['identity' => 'NIS/NISN atau password siswa tidak sesuai.']);
        }

        if ($student->student_status !== 'Active') {
            return back()
                ->withInput($request->only('identity', 'token'))
                ->withErrors(['identity' => 'Status akun siswa tidak aktif. Hubungi Admin TU.']);
        }

        try {
            $exam = $this->studentCbtAction->findActiveExamByToken($token, $student);
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput($request->only('identity', 'token'))
                ->withErrors(['token' => $e->getMessage()]);
        }

        Auth::guard('student')->login($student);
        $request->session()->regenerate();

        return redirect()->route('cbt.confirm', $exam);
    }

    /**
     * Verify exam token for an already-authenticated student.
     */
    public function verifyToken(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => 'required|string|size:6',
        ], [
            'token.required' => 'Token ujian wajib diisi.',
            'token.size' => 'Token ujian harus tepat 6 karakter.',
        ]);

        $student = Auth::guard('student')->user();
        abort_unless($student instanceof Student, 403);
        $student->load('classroom');

        try {
            $exam = $this->studentCbtAction->findActiveExamByToken((string) $request->input('token'), $student);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['token' => $e->getMessage()]);
        }

        return redirect()->route('cbt.confirm', $exam);
    }

    /**
     * Exam confirmation screen before starting the timer.
     */
    public function confirm(CbtExam $exam): View|RedirectResponse
    {
        $student = Auth::guard('student')->user();
        abort_unless($student instanceof Student, 403);
        $student->load('classroom');

        if (! $exam->isEligibleForStudent($student)) {
            return redirect()->route('cbt.portal')->with('error', 'Anda tidak terdaftar pada ujian ini.');
        }

        $exam->load(['subject', 'classroom'])->loadCount('questions');
        $attempt = CbtAttempt::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if ($attempt && $attempt->status === 'submitted') {
            return redirect()->route('cbt.result', $exam);
        }

        if ($exam->status !== 'active' && ! $attempt) {
            return redirect()->route('cbt.portal')->with('error', 'Ujian belum dibuka atau sudah selesai.');
        }

        return view('cbt.student.confirm', compact('student', 'exam', 'attempt'));
    }

    /**
     * Create or resume an attempt and enter the exam workspace.
     */
    public function start(CbtExam $exam): RedirectResponse
    {
        $student = Auth::guard('student')->user();
        abort_unless($student instanceof Student, 403);
        $student->load('classroom');

        if (! $exam->isEligibleForStudent($student) || $exam->status !== 'active') {
            return redirect()->route('cbt.portal')->with('error', 'Ujian tidak tersedia untuk saat ini.');
        }

        $attempt = $this->studentCbtAction->startOrResumeAttempt($exam, $student);
        if ($attempt->status === 'submitted') {
            return redirect()->route('cbt.result', $exam);
        }

        return redirect()->route('cbt.work', $exam);
    }

    /**
     * Student exam workspace screen.
     */
    public function work(CbtExam $exam): View|RedirectResponse
    {
        $student = Auth::guard('student')->user();
        abort_unless($student instanceof Student, 403);
        $student->load('classroom');

        $attempt = CbtAttempt::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $attempt) {
            return redirect()->route('cbt.confirm', $exam);
        }

        if ($attempt->status === 'submitted') {
            return redirect()->route('cbt.result', $exam);
        }

        $exam->load(['subject', 'classroom']);
        $rawQuestions = $exam->questions()->get()->keyBy('id');

        $orderedIds = is_array($attempt->question_order) && count($attempt->question_order) > 0
            ? $attempt->question_order
            : $rawQuestions->keys()->all();

        $questions = collect($orderedIds)
            ->map(fn ($id) => $rawQuestions->get($id))
            ->filter()
            ->values();

        // Append any newly added questions not in cached order
        foreach ($rawQuestions as $q) {
            if (! $questions->contains('id', $q->id)) {
                $questions->push($q);
            }
        }

        return view('cbt.student.work', compact('student', 'exam', 'attempt', 'questions'));
    }

    /**
     * AJAX progress, timer, and anti-cheat violation sync endpoint.
     */
    public function sync(Request $request, CbtExam $exam): JsonResponse
    {
        $student = Auth::guard('student')->user();
        abort_unless($student instanceof Student, 403);

        $attempt = CbtAttempt::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $updated = $this->studentCbtAction->syncProgress($attempt, $request->only([
            'answers',
            'doubtful',
            'remaining_seconds',
            'tab_violations',
        ]));

        return response()->json([
            'status' => $updated->status,
            'remaining_seconds' => $updated->remaining_seconds,
            'tab_violations' => $updated->tab_violations,
            'last_synced_at' => $updated->last_synced_at?->toIso8601String(),
        ]);
    }

    /**
     * Finalize and submit the student's exam attempt.
     */
    public function submit(Request $request, CbtExam $exam): RedirectResponse|JsonResponse
    {
        $student = Auth::guard('student')->user();
        abort_unless($student instanceof Student, 403);

        $attempt = CbtAttempt::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        if ($attempt->status === 'locked') {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'locked', 'message' => 'Ujian sedang terkunci oleh sistem pengawas.'], 423);
            }

            return redirect()->route('cbt.work', $exam)->with('error', 'Ujian Anda sedang terkunci. Hubungi proktor/pengawas untuk membuka kunci.');
        }

        $payload = [];
        if ($request->has('answers_json')) {
            $decoded = json_decode((string) $request->input('answers_json'), true);
            if (is_array($decoded)) {
                $payload['answers'] = $decoded;
            }
        } elseif ($request->has('answers')) {
            $payload['answers'] = $request->input('answers');
        }

        if ($request->has('remaining_seconds')) {
            $payload['remaining_seconds'] = (int) $request->input('remaining_seconds');
        }

        $submitted = $this->studentCbtAction->submitAttempt($attempt, $payload);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $submitted->status,
                'redirect' => route('cbt.result', $exam),
            ]);
        }

        return redirect()->route('cbt.result', $exam)->with('success', 'Jawaban ujian berhasil dikirim!');
    }

    /**
     * Show submission confirmation & score (if enabled).
     */
    public function result(CbtExam $exam): View|RedirectResponse
    {
        $student = Auth::guard('student')->user();
        abort_unless($student instanceof Student, 403);
        $student->load('classroom');

        $attempt = CbtAttempt::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $attempt) {
            return redirect()->route('cbt.portal');
        }

        if ($attempt->status !== 'submitted') {
            return redirect()->route('cbt.work', $exam);
        }

        $exam->load(['subject', 'classroom'])->loadCount('questions');

        return view('cbt.student.result', compact('student', 'exam', 'attempt'));
    }
}
