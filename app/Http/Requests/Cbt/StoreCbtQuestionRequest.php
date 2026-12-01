<?php

namespace App\Http\Requests\Cbt;

use Illuminate\Foundation\Http\FormRequest;

class StoreCbtQuestionRequest extends FormRequest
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
            'question_number' => 'nullable|integer|min:1',
            'question_type' => 'required|in:PG,PGK,BS,MENJODOHKAN,URAIAN',
            'question_text' => 'required|string',
            'weight' => 'required|numeric|min:0.5|max:100',
            'image' => 'nullable|image|max:2048',
            'remove_image' => 'nullable|boolean',
            'options_pg' => 'nullable|array',
            'key_pg' => 'nullable|string|max:5',
            'key_pgk' => 'nullable|array',
            'bs_statements' => 'nullable|array',
            'bs_keys' => 'nullable|array',
            'match_premises' => 'nullable|array',
            'match_responses' => 'nullable|array',
            'key_uraian' => 'nullable|string',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'question_type.required' => 'Tipe soal wajib dipilih.',
            'question_type.in' => 'Tipe soal tidak valid.',
            'question_text.required' => 'Teks pertanyaan wajib diisi.',
            'weight.required' => 'Bobot soal wajib diisi.',
            'image.image' => 'Lampiran soal harus berupa file gambar.',
            'image.max' => 'Ukuran gambar soal maksimal 2MB.',
        ];
    }
}
