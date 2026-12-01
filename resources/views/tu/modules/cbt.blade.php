@extends('layouts.app')

@section('title', 'CBT Ujian Online')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl p-6 text-white shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4" style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%); background-color: #1e3a8a;">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-blue-100 text-xs font-medium mb-2">
                <i class="fas fa-laptop-code"></i> Akademik &amp; Evaluasi Pembelajaran
            </div>
            <h1 class="text-2xl font-bold">CBT Ujian Online</h1>
            <p class="text-blue-100 text-sm mt-1">Pelaksanaan penilaian harian, PTS, dan PAS berbasis komputer/gawai secara terintegrasi.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('tu.subjects.index') }}" class="px-4 py-2.5 bg-white/15 hover:bg-white/25 text-white rounded-xl font-medium text-sm transition flex items-center gap-2">
                <i class="fas fa-book"></i> Mata Pelajaran
            </a>
            <a href="{{ route('tu.schedules.index') }}" class="px-4 py-2.5 bg-white text-blue-900 hover:bg-blue-50 rounded-xl font-semibold text-sm shadow transition flex items-center gap-2">
                <i class="fas fa-calendar-alt"></i> Jadwal Pelajaran
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-3">
                <i class="fas fa-database text-lg"></i>
            </div>
            <h2 class="font-bold text-gray-800 text-base">Bank Soal Terpusat</h2>
            <p class="text-sm text-gray-600 mt-1">Penyusunan paket soal pilihan ganda dan esai per mata pelajaran dan tingkat kelas.</p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3">
                <i class="fas fa-stopwatch text-lg"></i>
            </div>
            <h2 class="font-bold text-gray-800 text-base">Sesi &amp; Pengacakan Soal</h2>
            <p class="text-sm text-gray-600 mt-1">Penjadwalan sesi ujian dengan timer otomatis serta pengacakan urutan soal dan jawaban.</p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mb-3">
                <i class="fas fa-chart-bar text-lg"></i>
            </div>
            <h2 class="font-bold text-gray-800 text-base">Koreksi &amp; Rekap Nilai</h2>
            <p class="text-sm text-gray-600 mt-1">Penilaian otomatis soal objektif dan rekapitulasi hasil ujian untuk guru dan wali kelas.</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <div class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i class="fas fa-check-circle text-xl"></i>
            </div>
            <div>
                <h3 class="font-bold text-gray-800 text-base">Termasuk dalam Paket Layanan Sekolah (Gratis)</h3>
                <p class="text-sm text-gray-600 mt-1 leading-relaxed">
                    Modul CBT Ujian Online sudah termasuk dalam layanan penuh SIMS Terpadu tanpa biaya lisensi tambahan.
                    Untuk penjadwalan tugas dan materi harian saat ini, guru dan siswa dapat langsung menggunakan menu <strong>Kelas Saya (LMS)</strong> dan <strong>Ruang Belajar</strong>.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
