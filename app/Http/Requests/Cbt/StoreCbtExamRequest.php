<?php

namespace App\Http\Requests\Cbt;

use Illuminate\Foundation\Http\FormRequest;

class StoreCbtExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'subject_id' => 'required|exists:subjects,id',
            'classroom_id' => 'nullable|exists:classrooms,id',
            'target_level' => 'nullable|string|max:20',
            'teacher_id' => 'nullable|exists:teachers,id',
            'exam_type' => 'required|in:UH,UTS,UAS,Tryout,Quiz',
            'token' => 'nullable|string|size:6|alpha_num',
            'duration_minutes' => 'required|integer|min:5|max:360',
            'max_tab_violations' => 'required|integer|min:0|max:20',
            'shuffle_questions' => 'nullable|boolean',
            'shuffle_options' => 'nullable|boolean',
            'show_result_to_student' => 'nullable|boolean',
            'status' => 'nullable|in:draft,active,finished',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Nama ujian wajib diisi.',
            'subject_id.required' => 'Mata pelajaran wajib dipilih.',
            'subject_id.exists' => 'Mata pelajaran tidak ditemukan.',
            'exam_type.required' => 'Jenis ujian wajib dipilih.',
            'token.size' => 'Token ujian harus tepat 6 karakter.',
            'token.alpha_num' => 'Token ujian hanya boleh huruf dan angka.',
            'duration_minutes.required' => 'Durasi ujian wajib diisi.',
            'duration_minutes.min' => 'Durasi ujian minimal 5 menit.',
            'ends_at.after_or_equal' => 'Waktu selesai harus setelah waktu mulai.',
        ];
    }
}
