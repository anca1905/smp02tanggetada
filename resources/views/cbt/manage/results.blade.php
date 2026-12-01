@extends('layouts.app')

@section('title', 'Rekap Nilai & Analisis CBT')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="rounded-2xl p-6 text-white shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-4"
        style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); background-color: #1e3a8a;">
        <div>
            <a href="{{ route($routePrefix.'.index') }}" class="inline-flex items-center gap-1.5 text-xs text-blue-200 hover:text-white mb-2">
                <i class="fas fa-arrow-left"></i> Kembali ke Daftar Ujian
            </a>
            <h1 class="text-2xl font-bold">Nilai &amp; Analisis Butir: {{ $exam->title }}</h1>
            <p class="text-blue-100 text-sm mt-1">
                {{ $exam->subject->name ?? '-' }} &bull; {{ $exam->target_display }} &bull;
                Peserta Submit: <strong>{{ $attempts->where('status', 'submitted')->count() }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route($routePrefix.'.export-csv', $exam) }}"
                class="px-4 py-2.5 bg-white/15 hover:bg-white/25 text-white rounded-xl font-semibold text-sm transition flex items-center gap-2">
                <i class="fas fa-file-csv"></i> Export Nilai CSV
            </a>
            <form action="{{ route($routePrefix.'.sync-grades', $exam) }}" method="POST"
                onsubmit="confirmAction(event, this, 'Kirim Nilai ke Akademik?', 'Nilai akhir seluruh peserta yang sudah selesai akan disimpan ke tabel Nilai Siswa.', 'Ya, Sinkronkan')">
                @csrf
                <button type="submit"
                    class="px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl font-bold text-sm shadow transition flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-cloud-upload-alt"></i> Sinkron ke Nilai Siswa
                </button>
            </form>
        </div>
    </div>

    {{-- Sub-nav Tabs --}}
    <div class="flex flex-wrap items-center gap-2 bg-white p-2 rounded-xl border border-gray-200 shadow-sm">
        <a href="{{ route($routePrefix.'.questions', $exam) }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-gray-600 hover:bg-gray-100">
            <i class="fas fa-list-ol mr-1"></i> Bank Soal ({{ $questions->count() }})
        </a>
        <a href="{{ route($routePrefix.'.monitor', $exam) }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-gray-600 hover:bg-gray-100">
            <i class="fas fa-desktop mr-1"></i> Ruang Proktor Live
        </a>
        <a href="{{ route($routePrefix.'.results', $exam) }}" class="px-4 py-2 rounded-lg text-xs font-bold bg-blue-700 text-white">
            <i class="fas fa-award mr-1"></i> Nilai &amp; Analisis Butir
        </a>
    </div>

    {{-- Rekap Nilai Peserta --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="font-bold text-gray-800 text-base">Daftar Nilai Peserta</h2>
                <p class="text-xs text-gray-500">Jika ujian memiliki soal Uraian, klik <strong>Koreksi Uraian</strong> untuk menginput skor manual.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 font-semibold border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3">Siswa</th>
                        <th class="px-5 py-3">Kelas</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-center">Nilai Objektif</th>
                        <th class="px-5 py-3 text-center">Nilai Akhir</th>
                        <th class="px-5 py-3 text-center">Sinkron Nilai</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($attempts as $attempt)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-gray-900">{{ $attempt->student->student_name ?? '-' }}</div>
                                <div class="text-xs text-gray-500 font-mono">NIS: {{ $attempt->student->nis ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-700">{{ $attempt->student->classroom->name ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $attempt->status === 'submitted' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $attempt->status === 'submitted' ? 'Selesai' : ucfirst($attempt->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center font-mono">{{ number_format((float) $attempt->objective_score, 2) }}</td>
                            <td class="px-5 py-3.5 text-center font-mono font-bold text-blue-700 text-base">{{ number_format((float) $attempt->final_score, 2) }}</td>
                            <td class="px-5 py-3.5 text-center">
                                @if ($attempt->synced_to_grade)
                                    <span class="text-xs font-semibold text-emerald-600"><i class="fas fa-check-circle"></i> Tersinkron</span>
                                @else
                                    <span class="text-xs text-gray-400">Belum</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($essayQuestions->count() > 0)
                                    <button type="button" onclick='openEssayModal(@json($attempt))'
                                        class="px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold cursor-pointer">
                                        <i class="fas fa-pen mr-1"></i> Koreksi Uraian
                                    </button>
                                @else
                                    <span class="text-xs text-gray-400">Otomatis</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-gray-400">Belum ada peserta yang mengikuti ujian ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Analisis Butir Soal --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h2 class="font-bold text-gray-800 text-base">Analisis Butir Soal</h2>
            <p class="text-xs text-gray-500">Evaluasi tingkat kesukaran tiap nomor berdasarkan jawaban peserta yang sudah submit.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 font-semibold border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3 text-center">No</th>
                        <th class="px-5 py-3">Tipe</th>
                        <th class="px-5 py-3">Ringkasan Soal</th>
                        <th class="px-5 py-3 text-center">Menjawab</th>
                        <th class="px-5 py-3 text-center">Benar (%)</th>
                        <th class="px-5 py-3 text-center">Kesukaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($analysis as $item)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-3 text-center font-bold">{{ $item['question_number'] }}</td>
                            <td class="px-5 py-3 text-xs font-semibold text-indigo-700">{{ $item['type_label'] }}</td>
                            <td class="px-5 py-3 text-xs text-gray-600">{{ $item['excerpt'] }}</td>
                            <td class="px-5 py-3 text-center text-xs font-mono">{{ $item['answered_count'] }} / {{ $item['total_participants'] }}</td>
                            <td class="px-5 py-3 text-center text-xs font-mono font-bold">{{ $item['correct_count'] }} ({{ $item['correct_percent'] }}%)</td>
                            <td class="px-5 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold
                                    {{ $item['difficulty'] === 'Mudah' ? 'bg-emerald-100 text-emerald-700' : ($item['difficulty'] === 'Sedang' ? 'bg-blue-100 text-blue-700' : ($item['difficulty'] === 'Sukar' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600')) }}">
                                    {{ $item['difficulty'] }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Koreksi Uraian --}}
@if ($essayQuestions->count() > 0)
<div id="essayModal" class="fixed inset-0 bg-black/60 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-gray-50 rounded-t-2xl">
            <h3 id="essayModalTitle" class="text-lg font-bold text-gray-800">Koreksi Jawaban Uraian</h3>
            <button type="button" onclick="closeEssayModal()" class="text-gray-400 hover:text-gray-700 p-1 cursor-pointer">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <form id="essayForm" method="POST" action="#" class="p-6 space-y-4">
            @csrf
            <div id="essayQuestionsContainer" class="space-y-4"></div>
            <div class="flex justify-end gap-2 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeEssayModal()" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-semibold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-700 text-white text-sm font-bold cursor-pointer">Simpan Skor Uraian</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('js')
<script>
    const essayQuestions = @json($essayQuestions);
    const essayUrlTemplate = @json(route($routePrefix.'.attempts.essay', ['exam' => $exam->id, 'attempt' => '__AID__']));

    function openEssayModal(attempt) {
        document.getElementById('essayModalTitle').innerText = 'Koreksi Uraian: ' + (attempt.student?.student_name || 'Siswa');
        document.getElementById('essayForm').action = essayUrlTemplate.replace('__AID__', attempt.id);
        const container = document.getElementById('essayQuestionsContainer');
        const answers = attempt.answers || {};
        const scores = attempt.essay_scores || {};

        container.innerHTML = essayQuestions.map(q => {
            const ans = answers[String(q.id)] || '(Tidak dijawab)';
            const currentScore = scores[String(q.id)] ?? 0;
            return `<div class="p-4 rounded-xl border border-gray-200 bg-gray-50 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-indigo-700">Soal #${q.question_number} (Maks Bobot: ${q.weight})</span>
                </div>
                <p class="text-sm font-medium text-gray-800">${q.question_text}</p>
                <div class="p-3 rounded-lg bg-white border border-gray-200 text-sm text-gray-700 whitespace-pre-line">${String(ans)}</div>
                <div class="flex items-center gap-2 pt-1">
                    <label class="text-xs font-bold text-gray-700">Skor (0 - ${q.weight}):</label>
                    <input type="number" name="essay_scores[${q.id}]" value="${currentScore}" min="0" max="${q.weight}" step="0.5"
                        class="w-28 px-3 py-1.5 border border-gray-300 rounded-lg text-sm font-bold">
                </div>
            </div>`;
        }).join('');

        const modal = document.getElementById('essayModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeEssayModal() {
        const modal = document.getElementById('essayModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }
</script>
@endpush
