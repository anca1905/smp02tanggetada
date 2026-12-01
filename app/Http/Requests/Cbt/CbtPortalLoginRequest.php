<?php

namespace App\Http\Requests\Cbt;

use Illuminate\Foundation\Http\FormRequest;

class CbtPortalLoginRequest extends FormRequest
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
            'identity' => 'required|string|max:50',
            'password' => 'required|string',
            'token' => 'required|string|size:6',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identity.required' => 'NIS atau NISN wajib diisi.',
            'password.required' => 'Password siswa wajib diisi.',
            'token.required' => 'Token ujian wajib diisi.',
            'token.size' => 'Token ujian harus tepat 6 karakter.',
        ];
    }
}
