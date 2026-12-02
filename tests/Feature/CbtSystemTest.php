<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\CbtAttempt;
use App\Models\CbtExam;
use App\Models\Classroom;
use App\Models\Operator;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CbtSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.billing_suspended' => false]);
        Setting::updateOrCreate(['key' => 'billing_suspended'], ['value' => '0']);
    }

    protected function seedAcademicContext(): array
    {
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        $subject = Subject::create([
            'code' => 'MTK-01',
            'name' => 'Matematika',
        ]);

        $teacher = Teacher::factory()->create([
            'username' => 'guru_cbt',
            'password' => bcrypt('password'),
        ]);

        $classroom = Classroom::create([
            'name' => 'IX A',
            'level' => '9',
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
        ]);

        $student = Student::create([
            'nis' => '120001',
            'nisn' => '0099887766',
            'student_name' => 'Siswa CBT Test',
            'password' => bcrypt('password'),
            'gender' => 'M',
            'classroom_id' => $classroom->id,
            'student_status' => 'Active',
        ]);

        return compact('year', 'subject', 'teacher', 'classroom', 'student');
    }

    public function test_admin_tu_can_create_exam_regenerate_token_and_activate(): void
    {
        $ctx = $this->seedAcademicContext();
        $operator = Operator::factory()->create(['role_operator' => 'Admin TU']);

        $response = $this->actingAs($operator, 'operator')->post(route('tu.cbt.store'), [
            'title' => 'PTS Matematika Kelas 9',
            'subject_id' => $ctx['subject']->id,
            'target_level' => '9',
            'teacher_id' => $ctx['teacher']->id,
            'exam_type' => 'UTS',
            'duration_minutes' => 60,
            'max_tab_violations' => 3,
            'shuffle_questions' => '1',
            'shuffle_options' => '1',
            'show_result_to_student' => '1',
            'status' => 'draft',
        ]);

        $response->assertStatus(302);
        $exam = CbtExam::firstOrFail();
        $response->assertRedirect(route('tu.cbt.questions', $exam));
        $this->assertSame(6, strlen($exam->token));

        $oldToken = $exam->token;
        $this->actingAs($operator, 'operator')->post(route('tu.cbt.token', $exam))->assertRedirect();
        $exam->refresh();
        $this->assertSame(6, strlen($exam->token));
        $this->assertNotEquals($oldToken, $exam->token);

        $this->actingAs($operator, 'operator')->post(route('tu.cbt.status', $exam), [
            'status' => 'active',
        ])->assertRedirect();

        $this->assertSame('active', $exam->fresh()->status);
    }

    public function test_teacher_can_manage_own_exam_and_cannot_access_others(): void
    {
        $ctx = $this->seedAcademicContext();
        $otherTeacher = Teacher::factory()->create(['username' => 'guru_lain']);

        $this->actingAs($ctx['teacher'], 'teacher')->post(route('teacher.cbt.store'), [
            'title' => 'UH Matematika Bab 1',
            'subject_id' => $ctx['subject']->id,
            'classroom_id' => $ctx['classroom']->id,
            'exam_type' => 'UH',
            'duration_minutes' => 45,
            'max_tab_violations' => 2,
        ])->assertRedirect();

        $exam = CbtExam::firstOrFail();
        $this->assertSame($ctx['teacher']->id, $exam->teacher_id);

        $this->actingAs($otherTeacher, 'teacher')
            ->get(route('teacher.cbt.questions', $exam))
            ->assertStatus(403);
    }

    public function test_import_questions_via_csv_and_plain_text(): void
    {
        $ctx = $this->seedAcademicContext();
        $operator = Operator::factory()->create(['role_operator' => 'Admin TU']);

        $exam = CbtExam::create([
            'title' => 'Ujian Import',
            'subject_id' => $ctx['subject']->id,
            'target_level' => 'SEMUA',
            'exam_type' => 'UH',
            'token' => CbtExam::generateUniqueToken(),
            'duration_minutes' => 60,
            'status' => 'draft',
        ]);

        // Plain text import
        $textPayload = "1. Ibu kota Indonesia adalah\nA. Bandung\nB. Jakarta\nC. Surabaya\nD. Medan\nKunci: B\n\n2. [PGK] Bilangan genap:\nA. 2\nB. 3\nC. 4\nD. 5\nKunci: A,C";
        $this->actingAs($operator, 'operator')->post(route('tu.cbt.questions.import', $exam), [
            'import_mode' => 'text',
            'plain_text' => $textPayload,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(2, $exam->questions()->count());

        // CSV import replacing existing
        $csvContent = "nomor,tipe_soal,bobot,pertanyaan,opsi_a,opsi_b,opsi_c,opsi_d,opsi_e,kunci\n".
            "1,PG,2,2 + 2 = ?,3,4,5,6,,B\n".
            "2,URAIAN,5,Jelaskan hukum Newton 1!,,,,,,Benda diam tetap diam\n";
        $file = UploadedFile::fake()->createWithContent('soal.csv', $csvContent);

        $this->actingAs($operator, 'operator')->post(route('tu.cbt.questions.import', $exam), [
            'import_mode' => 'file',
            'file' => $file,
            'replace_existing' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(2, $exam->questions()->count());
        $this->assertDatabaseHas('cbt_questions', [
            'cbt_exam_id' => $exam->id,
            'question_type' => 'URAIAN',
        ]);
    }

    public function test_full_student_cbt_flow_scoring_anti_cheat_and_grade_sync(): void
    {
        $ctx = $this->seedAcademicContext();
        $operator = Operator::factory()->create(['role_operator' => 'Admin TU']);

        $exam = CbtExam::create([
            'title' => 'PAS Matematika Terpadu',
            'subject_id' => $ctx['subject']->id,
            'classroom_id' => $ctx['classroom']->id,
            'teacher_id' => $ctx['teacher']->id,
            'exam_type' => 'UAS',
            'token' => 'MAT99A',
            'duration_minutes' => 60,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'max_tab_violations' => 2,
            'show_result_to_student' => true,
            'status' => 'active',
        ]);

        // 5 AKMI Question Types totaling weight 10
        $qPg = $exam->questions()->create([
            'question_number' => 1,
            'question_type' => 'PG',
            'question_text' => '5 + 5 = ?',
            'options' => [['code' => 'A', 'text' => '9'], ['code' => 'B', 'text' => '10']],
            'answer_key' => 'B',
            'weight' => 2,
        ]);
        $qPgk = $exam->questions()->create([
            'question_number' => 2,
            'question_type' => 'PGK',
            'question_text' => 'Bilangan prima:',
            'options' => [['code' => 'A', 'text' => '2'], ['code' => 'B', 'text' => '4'], ['code' => 'C', 'text' => '5']],
            'answer_key' => ['A', 'C'],
            'weight' => 2,
        ]);
        $qBs = $exam->questions()->create([
            'question_number' => 3,
            'question_type' => 'BS',
            'question_text' => 'Benar atau salah:',
            'options' => ['items' => [['id' => 'p1', 'statement' => '2 adalah genap'], ['id' => 'p2', 'statement' => '3 adalah genap']]],
            'answer_key' => ['p1' => 'B', 'p2' => 'S'],
            'weight' => 2,
        ]);
        $qMatch = $exam->questions()->create([
            'question_number' => 4,
            'question_type' => 'MENJODOHKAN',
            'question_text' => 'Jodohkan:',
            'options' => [
                'premises' => [['id' => 'm1', 'text' => '2x2'], ['id' => 'm2', 'text' => '3x3']],
                'responses' => [['id' => 'r1', 'text' => '4'], ['id' => 'r2', 'text' => '9']],
            ],
            'answer_key' => ['m1' => 'r1', 'm2' => 'r2'],
            'weight' => 2,
        ]);
        $qEssay = $exam->questions()->create([
            'question_number' => 5,
            'question_type' => 'URAIAN',
            'question_text' => 'Jelaskan rumus luas persegi!',
            'options' => null,
            'answer_key' => 'sisi x sisi',
            'weight' => 2,
        ]);

        // 1. Student enters portal with NIS + password + token
        $this->post(route('cbt.enter'), [
            'identity' => '120001',
            'password' => 'password',
            'token' => 'WRONG1',
        ])->assertSessionHasErrors('token');

        $this->post(route('cbt.enter'), [
            'identity' => '120001',
            'password' => 'password',
            'token' => 'mat99a',
        ])->assertRedirect(route('cbt.confirm', $exam));

        // 2. Start exam & view workspace (verify strict screen-lock & anti-copy protections)
        $this->actingAs($ctx['student'], 'student')
            ->post(route('cbt.start', $exam))
            ->assertRedirect(route('cbt.work', $exam));

        $this->actingAs($ctx['student'], 'student')
            ->get(route('cbt.work', $exam))
            ->assertOk()
            ->assertSee('fullscreenLockOverlay')
            ->assertSee('privacyShield')
            ->assertSee('user-select: none')
            ->assertSee('@media print');

        $attempt = CbtAttempt::firstOrFail();

        // 3. Anti-cheat locks attempt on 2 violations, proctor unlocks it
        $this->actingAs($ctx['student'], 'student')
            ->postJson(route('cbt.sync', $exam), [
                'answers' => [(string) $qPg->id => 'B'],
                'remaining_seconds' => 3500,
                'tab_violations' => 2,
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'locked']);

        $this->actingAs($operator, 'operator')
            ->post(route('tu.cbt.attempts.unlock', [$exam, $attempt]))
            ->assertRedirect();

        $this->assertSame('in_progress', $attempt->fresh()->status);

        // 4. Student submits full answers (all objective correct = 8/10 = 80.00)
        $answersPayload = [
            (string) $qPg->id => 'B',
            (string) $qPgk->id => ['A', 'C'],
            (string) $qBs->id => ['p1' => 'B', 'p2' => 'S'],
            (string) $qMatch->id => ['m1' => 'r1', 'm2' => 'r2'],
            (string) $qEssay->id => 'Sisi dikali sisi',
        ];

        $this->actingAs($ctx['student'], 'student')
            ->post(route('cbt.submit', $exam), [
                'answers_json' => json_encode($answersPayload),
                'remaining_seconds' => 3000,
            ])
            ->assertRedirect(route('cbt.result', $exam));

        $attempt->refresh();
        $this->assertSame('submitted', $attempt->status);
        $this->assertEquals(80.00, (float) $attempt->objective_score);
        $this->assertEquals(80.00, (float) $attempt->final_score);

        // 5. Teacher scores essay (2/2) -> final_score becomes 100.00 and syncs to student_grades
        $this->actingAs($ctx['teacher'], 'teacher')
            ->post(route('teacher.cbt.attempts.essay', [$exam, $attempt]), [
                'essay_scores' => [(string) $qEssay->id => 2],
            ])
            ->assertRedirect();

        $this->assertEquals(100.00, (float) $attempt->fresh()->final_score);

        $this->actingAs($ctx['teacher'], 'teacher')
            ->post(route('teacher.cbt.sync-grades', $exam))
            ->assertRedirect();

        $this->assertDatabaseHas('student_grades', [
            'student_id' => $ctx['student']->id,
            'subject_id' => $ctx['subject']->id,
            'type' => 'UAS',
            'score' => 100.00,
        ]);

        // 6. Verify all management & student views render cleanly
        $this->actingAs($operator, 'operator')->get(route('tu.cbt.index'))->assertOk()->assertSee('PAS Matematika Terpadu');
        $this->actingAs($operator, 'operator')->get(route('tu.cbt.monitor', $exam))->assertOk()->assertSee('Ruang Proktor Live');
        $this->actingAs($operator, 'operator')->getJson(route('tu.cbt.monitor.data', $exam))->assertOk()->assertJsonPath('summary.submitted', 1);
        $this->actingAs($operator, 'operator')->get(route('tu.cbt.results', $exam))->assertOk()->assertSee('Analisis Butir Soal');
        $this->actingAs($operator, 'operator')->get(route('tu.cbt.template'))->assertOk();
        $this->actingAs($operator, 'operator')->get(route('tu.cbt.export-csv', $exam))->assertOk();
        $this->actingAs($ctx['teacher'], 'teacher')->get(route('teacher.cbt.index'))->assertOk()->assertSee('PAS Matematika Terpadu');
        $this->actingAs($ctx['student'], 'student')->get(route('student.cbt.index'))->assertOk()->assertSee('PAS Matematika Terpadu');
        $this->actingAs($ctx['student'], 'student')->get(route('cbt.portal'))->assertOk()->assertSee('PAS Matematika Terpadu');
    }

    public function test_simulation_seeder_creates_ready_to_use_cbt_accounts_and_exam(): void
    {
        $this->seed(\Database\Seeders\CbtSimulationSeeder::class);

        $this->assertDatabaseHas('operators', ['username' => 'simulasi_tu']);
        $this->assertDatabaseHas('teachers', ['username' => 'simulasi_guru']);
        $this->assertDatabaseHas('students', ['nis' => '990001']);
        $this->assertDatabaseHas('cbt_exams', ['token' => 'SIMCBT', 'status' => 'active']);

        $exam = CbtExam::where('token', 'SIMCBT')->firstOrFail();
        $this->assertSame(5, $exam->questions()->count());

        $this->post(route('cbt.enter'), [
            'identity' => '990001',
            'password' => 'simulasi123',
            'token' => 'SIMCBT',
        ])->assertRedirect(route('cbt.confirm', $exam));
    }
}
