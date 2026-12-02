<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\CbtExam;
use App\Models\Classroom;
use App\Models\Operator;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CbtSimulationSeeder extends Seeder
{
    /**
     * Seed simulation accounts and a ready-to-test CBT exam with 5 question types.
     */
    public function run(): void
    {
        $academicYear = AcademicYear::where('is_active', true)->first()
            ?? AcademicYear::first()
            ?? AcademicYear::create([
                'name' => '2026/2027',
                'semester' => 'Ganjil',
                'is_active' => true,
            ]);

        $operator = Operator::updateOrCreate(
            ['username' => 'simulasi_tu'],
            [
                'name' => 'Admin Simulasi CBT',
                'password' => Hash::make('simulasi123'),
                'role' => 'SMP',
            ]
        );
        $operator->forceFill(['role_operator' => 'Tata Usaha'])->save();

        $teacher = Teacher::updateOrCreate(
            ['username' => 'simulasi_guru'],
            [
                'name' => 'Guru Simulasi CBT, S.Pd',
                'gender' => 'Male',
                'employee_id' => '199001012026011001',
                'phone' => '081200009900',
                'subject' => 'Informatika / Simulasi CBT',
                'status' => 'Active',
                'password' => Hash::make('simulasi123'),
            ]
        );

        $subject = Subject::first()
            ?? Subject::create([
                'code' => 'SIM-CBT',
                'name' => 'Simulasi Asesmen Digital',
            ]);

        $classroom = Classroom::first()
            ?? Classroom::create([
                'name' => 'IX Simulasi',
                'level' => '9',
                'academic_year_id' => $academicYear->id,
                'teacher_id' => $teacher->id,
            ]);

        $students = [
            [
                'nis' => '990001',
                'nisn' => '9900010001',
                'student_name' => 'Siswa Simulasi 1',
            ],
            [
                'nis' => '990002',
                'nisn' => '9900020002',
                'student_name' => 'Siswa Simulasi 2',
            ],
        ];

        foreach ($students as $row) {
            Student::updateOrCreate(
                ['nis' => $row['nis']],
                [
                    'nisn' => $row['nisn'],
                    'student_name' => $row['student_name'],
                    'password' => Hash::make('simulasi123'),
                    'gender' => 'M',
                    'classroom_id' => $classroom->id,
                    'student_status' => 'Active',
                ]
            );
        }

        $exam = CbtExam::updateOrCreate(
            ['token' => 'SIMCBT'],
            [
                'title' => 'Simulasi Ujian CBT Terpadu (5 Tipe Soal)',
                'subject_id' => $subject->id,
                'classroom_id' => null,
                'target_level' => 'SEMUA',
                'teacher_id' => $teacher->id,
                'academic_year_id' => $academicYear->id,
                'exam_type' => 'Tryout',
                'duration_minutes' => 60,
                'shuffle_questions' => false,
                'shuffle_options' => false,
                'max_tab_violations' => 3,
                'show_result_to_student' => true,
                'status' => 'active',
            ]
        );

        if ($exam->questions()->count() === 0) {
            $exam->questions()->createMany([
                [
                    'question_number' => 1,
                    'question_type' => 'PG',
                    'question_text' => 'Ibu kota Negara Kesatuan Republik Indonesia yang ditetapkan secara konstitusional dan menjadi pusat pemerintahan sejak proklamasi adalah...',
                    'options' => [
                        ['code' => 'A', 'text' => 'Surabaya'],
                        ['code' => 'B', 'text' => 'Jakarta'],
                        ['code' => 'C', 'text' => 'Bandung'],
                        ['code' => 'D', 'text' => 'Makassar'],
                    ],
                    'answer_key' => 'B',
                    'weight' => 2,
                ],
                [
                    'question_number' => 2,
                    'question_type' => 'PGK',
                    'question_text' => 'Manakah dari bilangan berikut yang termasuk bilangan prima? (Pilih lebih dari satu jawaban)',
                    'options' => [
                        ['code' => 'A', 'text' => '2'],
                        ['code' => 'B', 'text' => '4'],
                        ['code' => 'C', 'text' => '5'],
                        ['code' => 'D', 'text' => '9'],
                    ],
                    'answer_key' => ['A', 'C'],
                    'weight' => 2,
                ],
                [
                    'question_number' => 3,
                    'question_type' => 'BS',
                    'question_text' => 'Tentukan apakah pernyataan berikut Benar (B) atau Salah (S):',
                    'options' => [
                        'items' => [
                            ['id' => 'p1', 'statement' => 'Air mendidih pada suhu 100 derajat Celcius pada tekanan udara normal.'],
                            ['id' => 'p2', 'statement' => 'Matahari terbit dari arah barat setiap pagi.'],
                            ['id' => 'p3', 'statement' => 'Segitiga memiliki tiga buah sisi.'],
                        ],
                    ],
                    'answer_key' => ['p1' => 'B', 'p2' => 'S', 'p3' => 'B'],
                    'weight' => 2,
                ],
                [
                    'question_number' => 4,
                    'question_type' => 'MENJODOHKAN',
                    'question_text' => 'Pasangkan negara di sebelah kiri dengan ibu kotanya di sebelah kanan:',
                    'options' => [
                        'premises' => [
                            ['id' => 'm1', 'text' => 'Indonesia'],
                            ['id' => 'm2', 'text' => 'Jepang'],
                            ['id' => 'm3', 'text' => 'Malaysia'],
                        ],
                        'responses' => [
                            ['id' => 'r1', 'text' => 'Jakarta'],
                            ['id' => 'r2', 'text' => 'Tokyo'],
                            ['id' => 'r3', 'text' => 'Kuala Lumpur'],
                        ],
                    ],
                    'answer_key' => ['m1' => 'r1', 'm2' => 'r2', 'm3' => 'r3'],
                    'weight' => 2,
                ],
                [
                    'question_number' => 5,
                    'question_type' => 'URAIAN',
                    'question_text' => 'Jelaskan secara singkat manfaat penerapan ujian berbasis komputer (CBT) dibandingkan ujian berbasis kertas di sekolah!',
                    'options' => null,
                    'answer_key' => 'Hemat biaya kertas, koreksi objektif otomatis dan cepat, meminimalkan kecurangan, dan hasil lebih akurat.',
                    'weight' => 2,
                ],
            ]);
        }
    }
}
