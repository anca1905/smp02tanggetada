<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <title>Hasil Ujian - {{ $exam->title }}</title>
    @include('partials.favicon')
    @vite('resources/css/app.css')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-lg bg-white rounded-2xl shadow-lg border border-slate-200 p-8 text-center space-y-5">
        <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto text-3xl">
            <i class="fas fa-check-circle"></i>
        </div>

        <div>
            <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold">Ujian Telah Diselesaikan</span>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">{{ $exam->title }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $exam->subject->name ?? '-' }} &bull; {{ $student->student_name }} ({{ $student->nis }})</p>
        </div>

        @if ($exam->show_result_to_student)
            <div class="bg-blue-50 border border-blue-200 rounded-2xl p-6">
                <p class="text-xs font-bold text-blue-700 uppercase tracking-wider">Skor Sementara / Akhir</p>
                <p class="text-4xl font-extrabold text-blue-900 font-mono mt-1">{{ number_format((float) $attempt->final_score, 2) }}</p>
                <p class="text-xs text-blue-600 mt-2">
                    Nilai Objektif: <strong>{{ number_format((float) $attempt->objective_score, 2) }}</strong>
                    @if ($exam->questions()->where('question_type', 'URAIAN')->exists())
                        &bull; Soal uraian akan diperbarui setelah dikoreksi guru.
                    @endif
                </p>
            </div>
        @else
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs text-slate-600">
                Jawaban Anda telah tercatat dengan aman di server. Nilai akan diumumkan oleh guru mata pelajaran.
            </div>
        @endif

        <div class="text-xs text-slate-400">
            Waktu Submit: {{ $attempt->submitted_at?->format('d M Y, H:i:s') ?? '-' }}
        </div>

        <div class="flex flex-col sm:flex-row gap-2 pt-2">
            <a href="{{ route('cbt.portal') }}" class="flex-1 py-2.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-sm font-bold">
                Kembali ke Portal CBT
            </a>
            <a href="{{ route('student.dashboard') }}" class="flex-1 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold">
                Ruang Belajar
            </a>
        </div>
    </div>
</body>
</html>
