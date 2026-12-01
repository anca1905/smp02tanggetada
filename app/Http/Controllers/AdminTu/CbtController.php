<?php

namespace App\Http\Controllers\AdminTu;

use App\Http\Controllers\Cbt\BaseCbtManagementController;
use App\Models\CbtExam;

class CbtController extends BaseCbtManagementController
{
    protected function routePrefix(): string
    {
        return 'tu.cbt';
    }

    protected function currentTeacherId(): ?int
    {
        return null;
    }

    protected function authorizeExam(CbtExam $exam): void
    {
        // Admin TU & Kepala Sekolah can manage all CBT exams.
    }
}
