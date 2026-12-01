@extends('layouts.app')

@section('title', 'CBT Ujian Online')

@section('content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="rounded-2xl p-6 text-white shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4"
        style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%); background-color: #1e3a8a;">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-blue-100 text-xs font-medium mb-2">
                <i class="fas fa-laptop-code"></i> Computer-Based Test (CBT) Terpadu
            </div>
            <h1 class="text-2xl font-bold">Manajemen Jadwal &amp; Token Ujian CBT</h1>
            <p class="text-blue-100 text-sm mt-1">
                Kelola jadwal ujian, token akses 6 karakter, bank soal (PG, PGK, BS, Menjodohkan, Uraian), serta ruang proktor live.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('cbt.portal') }}" target="_blank"
                class="px-4 py-2.5 bg-white/15 hover:bg-white/25 text-white rounded-xl font-medium text-sm transition flex items-center gap-2">
                <i class="fas fa-external-link-alt"></i> Portal Siswa (/cbt)
            </a>
            <button type="button" onclick="openExamModal()"
                class="px-4 py-2.5 bg-white text-blue-900 hover:bg-blue-50 rounded-xl font-bold text-sm shadow transition flex items-center gap-2 cursor-pointer">
                <i class="fas fa-plus-circle"></i> Buat Jadwal Ujian
            </button>
        </div>
    </div>

    {{-- Stats Ringkas --}}
    @php
        $totalExams = $exams->count();
        $activeCount = $exams->where('status', 'active')->count();
        $totalQuestions = $exams->sum('questions_count');
        $totalAttempts = $exams->sum('attempts_count');
    @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div>
                <p class="text-xs text-gray-500 font-medium">Total Jadwal</p>
                <p class="text-xl font-bold text-gray-800">{{ $totalExams }}</p>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i class="fas fa-broadcast-tower"></i>
            </div>
            <div>
                <p class="text-xs text-gray-500 font-medium">Ujian Aktif</p>
                <p class="text-xl font-bold text-emerald-600">{{ $activeCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <i class="fas fa-book-open"></i>
            </div>
            <div>
                <p class="text-xs text-gray-500 font-medium">Total Butir Soal</p>
                <p class="text-xl font-bold text-gray-800">{{ $totalQuestions }}</p>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <i class="fas fa-user-check"></i>
            </div>
            <div>
                <p class="text-xs text-gray-500 font-medium">Peserta Mengerjakan</p>
                <p class="text-xl font-bold text-gray-800">{{ $totalAttempts }}</p>
            </div>
        </div>
    </div>

    {{-- Tabel Jadwal Ujian --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-gray-800 text-base">Daftar Jadwal Ujian CBT</h2>
                <p class="text-xs text-gray-500">Aktifkan ujian dan bagikan Token 6 karakter kepada siswa di ruang ujian.</p>
            </div>
            <a href="{{ route($routePrefix.'.template') }}"
                class="text-xs font-semibold text-blue-600 hover:text-blue-800 flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50">
                <i class="fas fa-download"></i> Template Soal (CSV)
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 font-semibold border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3.5">Ujian &amp; Mapel</th>
                        <th class="px-5 py-3.5">Target &amp; Durasi</th>
                        <th class="px-5 py-3.5">Token Akses</th>
                        <th class="px-5 py-3.5 text-center">Soal / Peserta</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Kelola</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($exams as $exam)
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">{{ $exam->exam_type }}</span>
                                    <span class="font-bold text-gray-900">{{ $exam->title }}</span>
                                </div>
                                <div class="text-xs text-gray-500 mt-1">
                                    <i class="fas fa-book mr-1 text-gray-400"></i>{{ $exam->subject->name ?? '-' }}
                                    @if ($exam->teacher)
                                        <span class="mx-1">&bull;</span> {{ $exam->teacher->name }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-xs text-gray-600">
                                <div class="font-semibold text-gray-800">{{ $exam->target_display }}</div>
                                <div class="text-gray-500 mt-0.5">
                                    <i class="far fa-clock mr-1"></i>{{ $exam->duration_minutes }} menit
                                    &bull; Maks tab: {{ $exam->max_tab_violations > 0 ? $exam->max_tab_violations.'x' : 'Bebas' }}
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="inline-flex items-center gap-2 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1">
                                    <span class="font-mono font-extrabold text-amber-900 tracking-widest text-sm">{{ $exam->token }}</span>
                                    <button type="button" onclick="copyToken('{{ $exam->token }}')" title="Salin Token"
                                        class="text-amber-700 hover:text-amber-950 cursor-pointer">
                                        <i class="far fa-copy text-xs"></i>
                                    </button>
                                    <form action="{{ route($routePrefix.'.token', $exam) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" title="Acak Ulang Token"
                                            class="text-amber-700 hover:text-amber-950 cursor-pointer">
                                            <i class="fas fa-sync-alt text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <span class="font-bold text-gray-800">{{ $exam->questions_count }}</span> <span class="text-xs text-gray-500">soal</span>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $exam->attempts_count }} peserta</div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <form action="{{ route($routePrefix.'.status', $exam) }}" method="POST" class="inline-flex items-center gap-1">
                                    @csrf
                                    <select name="status" onchange="this.form.submit()"
                                        class="text-xs font-bold rounded-full px-3 py-1 border focus:outline-none cursor-pointer
                                        {{ $exam->status === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($exam->status === 'finished' ? 'bg-slate-100 text-slate-700 border-slate-200' : 'bg-amber-50 text-amber-700 border-amber-200') }}">
                                        <option value="draft" {{ $exam->status === 'draft' ? 'selected' : '' }}>Draft (Tutup)</option>
                                        <option value="active" {{ $exam->status === 'active' ? 'selected' : '' }}>Aktif (Buka)</option>
                                        <option value="finished" {{ $exam->status === 'finished' ? 'selected' : '' }}>Selesai</option>
                                    </select>
                                </form>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <a href="{{ route($routePrefix.'.questions', $exam) }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold flex items-center gap-1">
                                        <i class="fas fa-list-ol"></i> Soal
                                    </a>
                                    <a href="{{ route($routePrefix.'.monitor', $exam) }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold flex items-center gap-1">
                                        <i class="fas fa-desktop"></i> Proktor
                                    </a>
                                    <a href="{{ route($routePrefix.'.results', $exam) }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold flex items-center gap-1">
                                        <i class="fas fa-award"></i> Nilai
                                    </a>
                                    <button type="button" onclick='openEditExamModal(@json($exam))'
                                        class="p-1.5 rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 text-xs cursor-pointer" title="Edit Jadwal">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="{{ route($routePrefix.'.destroy', $exam) }}" method="POST"
                                        onsubmit="confirmDelete(event, this)" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 text-xs cursor-pointer" title="Hapus Jadwal">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                                <i class="fas fa-laptop-code text-3xl mb-2 block text-gray-300"></i>
                                Belum ada jadwal ujian CBT. Klik <strong>Buat Jadwal Ujian</strong> untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Create / Edit Jadwal Ujian --}}
<div id="examModal" class="fixed inset-0 bg-black/60 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-gray-50 rounded-t-2xl">
            <h3 id="examModalTitle" class="text-lg font-bold text-gray-800">Buat Jadwal Ujian CBT</h3>
            <button type="button" onclick="closeExamModal()" class="text-gray-400 hover:text-gray-700 p-1 cursor-pointer">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <form id="examForm" method="POST" action="{{ route($routePrefix.'.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="examFormMethod" value="POST">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Nama Ujian <span class="text-red-500">*</span></label>
                    <input type="text" name="title" id="exam_title" required placeholder="Contoh: PTS Ganjil Matematika Kelas IX"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Mata Pelajaran <span class="text-red-500">*</span></label>
                    <select name="subject_id" id="exam_subject_id" required
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Jenis Evaluasi <span class="text-red-500">*</span></label>
                    <select name="exam_type" id="exam_type" required
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="UH">Ulangan Harian (UH)</option>
                        <option value="UTS" selected>Ujian Tengah Semester (UTS/PTS)</option>
                        <option value="UAS">Ujian Akhir Semester (UAS/PAS)</option>
                        <option value="Tryout">Tryout / Asesmen</option>
                        <option value="Quiz">Kuis</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Target Kelas Spesifik</label>
                    <select name="classroom_id" id="exam_classroom_id"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="">-- Berdasarkan Tingkat / Semua Kelas --</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}">{{ $classroom->name }} (Tingkat {{ $classroom->level }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Target Tingkat (Jika Kelas Kosong)</label>
                    <select name="target_level" id="exam_target_level"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="SEMUA">Semua Tingkat</option>
                        <option value="7">Kelas 7</option>
                        <option value="8">Kelas 8</option>
                        <option value="9">Kelas 9</option>
                    </select>
                </div>

                @if (! $isTeacherPortal)
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Guru Pengampu (Opsional)</label>
                        <select name="teacher_id" id="exam_teacher_id"
                            class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            <option value="">-- Semua / Admin TU --</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Durasi (Menit) <span class="text-red-500">*</span></label>
                    <input type="number" name="duration_minutes" id="exam_duration_minutes" value="60" min="5" max="360" required
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Token 6 Karakter (Opsional)</label>
                    <input type="text" name="token" id="exam_token" maxlength="6" placeholder="Otomatis jika kosong"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm font-mono uppercase focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Batas Pindah Tab (Anti-Curang)</label>
                    <input type="number" name="max_tab_violations" id="exam_max_tab_violations" value="3" min="0" max="20" required
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <p class="text-[11px] text-gray-400 mt-1">Isi 0 untuk menonaktifkan kunci otomatis.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Status Sesi</label>
                    <select name="status" id="exam_status"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="draft">Draft (Belum Dibuka)</option>
                        <option value="active">Aktif (Siswa Bisa Masuk)</option>
                        <option value="finished">Selesai</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                <label class="flex items-center gap-2 text-sm text-gray-700 bg-gray-50 px-3 py-2.5 rounded-xl border border-gray-200 cursor-pointer">
                    <input type="checkbox" name="shuffle_questions" id="exam_shuffle_questions" value="1" checked class="rounded text-blue-600">
                    <span>Acak Urutan Soal</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-700 bg-gray-50 px-3 py-2.5 rounded-xl border border-gray-200 cursor-pointer">
                    <input type="checkbox" name="shuffle_options" id="exam_shuffle_options" value="1" checked class="rounded text-blue-600">
                    <span>Acak Opsi PG</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-700 bg-gray-50 px-3 py-2.5 rounded-xl border border-gray-200 cursor-pointer">
                    <input type="checkbox" name="show_result_to_student" id="exam_show_result" value="1" checked class="rounded text-blue-600">
                    <span>Tampilkan Nilai</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeExamModal()"
                    class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-sm font-bold shadow cursor-pointer">
                    <i class="fas fa-save mr-1"></i> Simpan Jadwal
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
<script>
    const examStoreUrl = @json(route($routePrefix.'.store'));
    const examUpdateTemplateUrl = @json(route($routePrefix.'.update', ['exam' => '__ID__']));

    function openExamModal() {
        document.getElementById('examModalTitle').innerText = 'Buat Jadwal Ujian CBT';
        document.getElementById('examForm').action = examStoreUrl;
        document.getElementById('examFormMethod').value = 'POST';
        document.getElementById('exam_title').value = '';
        document.getElementById('exam_subject_id').value = '';
        document.getElementById('exam_classroom_id').value = '';
        document.getElementById('exam_target_level').value = 'SEMUA';
        const teacherSelect = document.getElementById('exam_teacher_id');
        if (teacherSelect) teacherSelect.value = '';
        document.getElementById('exam_type').value = 'UTS';
        document.getElementById('exam_token').value = '';
        document.getElementById('exam_duration_minutes').value = 60;
        document.getElementById('exam_max_tab_violations').value = 3;
        document.getElementById('exam_status').value = 'draft';
        document.getElementById('exam_shuffle_questions').checked = true;
        document.getElementById('exam_shuffle_options').checked = true;
        document.getElementById('exam_show_result').checked = true;

        const modal = document.getElementById('examModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function openEditExamModal(exam) {
        document.getElementById('examModalTitle').innerText = 'Edit Jadwal Ujian';
        document.getElementById('examForm').action = examUpdateTemplateUrl.replace('__ID__', exam.id);
        document.getElementById('examFormMethod').value = 'PUT';
        document.getElementById('exam_title').value = exam.title || '';
        document.getElementById('exam_subject_id').value = exam.subject_id || '';
        document.getElementById('exam_classroom_id').value = exam.classroom_id || '';
        document.getElementById('exam_target_level').value = exam.target_level && exam.target_level !== 'KELAS' ? exam.target_level : 'SEMUA';
        const teacherSelect = document.getElementById('exam_teacher_id');
        if (teacherSelect) teacherSelect.value = exam.teacher_id || '';
        document.getElementById('exam_type').value = exam.exam_type || 'UTS';
        document.getElementById('exam_token').value = exam.token || '';
        document.getElementById('exam_duration_minutes').value = exam.duration_minutes || 60;
        document.getElementById('exam_max_tab_violations').value = exam.max_tab_violations ?? 3;
        document.getElementById('exam_status').value = exam.status || 'draft';
        document.getElementById('exam_shuffle_questions').checked = !!exam.shuffle_questions;
        document.getElementById('exam_shuffle_options').checked = !!exam.shuffle_options;
        document.getElementById('exam_show_result').checked = !!exam.show_result_to_student;

        const modal = document.getElementById('examModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeExamModal() {
        const modal = document.getElementById('examModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function copyToken(token) {
        navigator.clipboard?.writeText(token).then(() => {
            Swal.fire({
                icon: 'success',
                title: 'Token Disalin',
                text: 'Token ujian ' + token + ' siap dibagikan ke siswa.',
                timer: 1800,
                showConfirmButton: false
            });
        });
    }
</script>
@endpush
