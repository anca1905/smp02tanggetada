<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Cbt\BaseCbtManagementController;
use App\Models\CbtExam;
use Illuminate\Support\Facades\Auth;

class CbtController extends BaseCbtManagementController
{
    protected function routePrefix(): string
    {
        return 'teacher.cbt';
    }

    protected function currentTeacherId(): ?int
    {
        return (int) Auth::guard('teacher')->id();
    }

    protected function authorizeExam(CbtExam $exam): void
    {
        abort_unless((int) $exam->teacher_id === (int) Auth::guard('teacher')->id(), 403, 'Anda tidak memiliki akses ke jadwal ujian ini.');
    }
}
