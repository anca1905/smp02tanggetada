<?php

namespace App\Http\Requests\Cbt;

use Illuminate\Foundation\Http\FormRequest;

class ImportCbtQuestionsRequest extends FormRequest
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
            'import_mode' => 'required|in:file,text',
            'file' => 'required_if:import_mode,file|nullable|file|mimes:csv,txt,docx|max:5120',
            'plain_text' => 'required_if:import_mode,text|nullable|string',
            'replace_existing' => 'nullable|boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'import_mode.required' => 'Metode import wajib dipilih.',
            'file.required_if' => 'File CSV atau Word (.docx) wajib dipilih.',
            'file.mimes' => 'Format file yang didukung adalah CSV, TXT, atau Word (.docx).',
            'plain_text.required_if' => 'Teks soal wajib diisi jika memilih mode paste teks.',
        ];
    }
}
