@extends('layouts.student')

@section('title', 'CBT Ujian Online')

@section('content')
    <div class="space-y-5">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
            <h2 class="text-base font-bold text-gray-800 flex items-center gap-2">
                <i class="fas fa-laptop-code text-indigo-600"></i> Masuk Ujian dengan Token
            </h2>
            <p class="text-xs text-gray-500 mt-1">Masukkan token 6 karakter yang diberikan oleh guru/pengawas ujian.</p>

            @if ($errors->any())
                <div class="mt-3 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('cbt.verify-token') }}" method="POST" class="mt-3 flex gap-2">
                @csrf
                <input type="text" name="token" maxlength="6" required placeholder="TOKEN 6 KARAKTER"
                    class="flex-1 px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm font-mono font-bold uppercase tracking-widest focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                <button type="submit" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow cursor-pointer">
                    Mulai
                </button>
            </form>
        </div>

        <div class="space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400 px-1">Daftar Ujian Aktif</h3>
            @forelse ($activeExams as $exam)
                @php $attempt = $attemptsByExam->get($exam->id); @endphp
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center justify-between gap-3">
                    <div>
                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">{{ $exam->exam_type }}</span>
                        <h4 class="font-bold text-gray-900 text-sm mt-1">{{ $exam->title }}</h4>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ $exam->subject->name ?? '-' }} &bull; {{ $exam->questions_count }} soal &bull; {{ $exam->duration_minutes }} mnt
                        </p>
                    </div>
                    @if ($attempt && $attempt->status === 'submitted')
                        <a href="{{ route('cbt.result', $exam) }}" class="px-3 py-2 rounded-xl bg-emerald-100 text-emerald-800 text-xs font-bold shrink-0">
                            Lihat Hasil
                        </a>
                    @elseif ($attempt)
                        <a href="{{ route('cbt.work', $exam) }}" class="px-3 py-2 rounded-xl bg-amber-500 text-white text-xs font-bold shrink-0">
                            Lanjutkan
                        </a>
                    @else
                        <span class="text-[11px] text-gray-400 font-semibold shrink-0">Butuh Token</span>
                    @endif
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center text-gray-400 text-xs">
                    Belum ada ujian aktif untuk kelas {{ $student->classroom->name ?? 'Anda' }} saat ini.
                </div>
            @endforelse
        </div>
    </div>
@endsection
