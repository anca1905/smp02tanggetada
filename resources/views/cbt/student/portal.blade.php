<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <title>Portal CBT Ujian Online - {{ $site_settings['app_name'] ?? 'SIMS Sekolah' }}</title>
    @include('partials.favicon')
    @vite('resources/css/app.css')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <img src="{{ isset($site_settings['school_logo']) ? asset('storage/' . $site_settings['school_logo']) : 'https://upload.wikimedia.org/wikipedia/commons/9/9c/Logo_of_Ministry_of_Education_and_Culture_of_Republic_of_Indonesia.svg' }}"
                    alt="Logo Sekolah" class="h-9 w-auto">
                <div>
                    <div class="font-bold text-slate-900 text-sm sm:text-base">{{ $site_settings['app_name'] ?? 'SIMS Sekolah' }}</div>
                    <div class="text-[11px] text-slate-500">CBT Ujian Online Terpadu</div>
                </div>
            </a>
            <div class="flex items-center gap-2">
                @if ($student)
                    <a href="{{ route('student.dashboard') }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                        <i class="fas fa-book-open mr-1"></i> Ruang Belajar
                    </a>
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold cursor-pointer">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('home') }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                        <i class="fas fa-home mr-1"></i> Beranda
                    </a>
                @endif
            </div>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-lg">
            @if (session('error'))
                <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm space-y-1">
                    @foreach ($errors->all() as $err)
                        <div><i class="fas fa-exclamation-triangle mr-1"></i> {{ $err }}</div>
                    @endforeach
                </div>
            @endif

            @if (! $student)
                {{-- Form Login Siswa + Token --}}
                <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
                    <div class="p-6 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); background-color: #1e3a8a;">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-blue-100 text-xs font-semibold mb-2">
                            <i class="fas fa-shield-alt"></i> Ruang Ujian Digital Siswa
                        </div>
                        <h1 class="text-xl font-bold">Masuk CBT Ujian Online</h1>
                        <p class="text-blue-100 text-xs mt-1">Masukkan NIS / NISN, password akun siswa, dan Token 6 karakter dari pengawas.</p>
                    </div>

                    <form method="POST" action="{{ route('cbt.enter') }}" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">NIS atau NISN <span class="text-red-500">*</span></label>
                            <input type="text" name="identity" value="{{ old('identity') }}" required autofocus placeholder="Contoh: 120001"
                                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Password Siswa <span class="text-red-500">*</span></label>
                            <input type="password" name="password" required placeholder="Masukkan password akun siswa"
                                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Token Ujian (6 Karakter) <span class="text-red-500">*</span></label>
                            <input type="text" name="token" value="{{ old('token') }}" required maxlength="6" placeholder="Contoh: A7K9M2"
                                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-base font-mono font-bold uppercase tracking-widest focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>

                        <button type="submit"
                            class="w-full py-3 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold text-sm shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fas fa-sign-in-alt"></i> Verifikasi &amp; Lanjut ke Konfirmasi
                        </button>
                    </form>
                </div>
            @else
                {{-- Sudah Login sebagai Siswa --}}
                <div class="space-y-4">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <p class="text-xs text-slate-500">Peserta Terautentikasi</p>
                                <h1 class="text-lg font-bold text-slate-900">{{ $student->student_name }}</h1>
                                <p class="text-xs text-slate-500 font-mono">NIS: {{ $student->nis }} &bull; Kelas: {{ $student->classroom->name ?? '-' }}</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Siap Ujian</span>
                        </div>

                        <form method="POST" action="{{ route('cbt.verify-token') }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="token" value="{{ old('token') }}" required maxlength="6" placeholder="TOKEN 6 KARAKTER"
                                class="flex-1 px-4 py-2.5 border border-slate-300 rounded-xl font-mono font-bold uppercase tracking-widest text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold text-sm cursor-pointer">
                                Masuk Ujian
                            </button>
                        </form>
                    </div>

                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                        <h2 class="font-bold text-slate-800 text-sm mb-3">Jadwal Ujian Aktif untuk Kelas Anda</h2>
                        <div class="space-y-3">
                            @forelse ($activeExams as $exam)
                                @php $attempt = $attemptsByExam->get($exam->id); @endphp
                                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between gap-3">
                                    <div>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-blue-100 text-blue-800">{{ $exam->exam_type }}</span>
                                        <h3 class="font-bold text-slate-900 text-sm mt-1">{{ $exam->title }}</h3>
                                        <p class="text-xs text-slate-500">{{ $exam->subject->name ?? '-' }} &bull; {{ $exam->questions_count }} soal &bull; {{ $exam->duration_minutes }} menit</p>
                                    </div>
                                    @if ($attempt && $attempt->status === 'submitted')
                                        <a href="{{ route('cbt.result', $exam) }}" class="px-3 py-2 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-bold shrink-0">
                                            Selesai
                                        </a>
                                    @elseif ($attempt)
                                        <a href="{{ route('cbt.work', $exam) }}" class="px-3 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shrink-0">
                                            Lanjutkan
                                        </a>
                                    @else
                                        <span class="text-[11px] text-slate-400 font-medium shrink-0">Masukkan Token</span>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-slate-400 text-center py-4">Belum ada jadwal ujian aktif untuk kelas Anda.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </main>
</body>
</html>
