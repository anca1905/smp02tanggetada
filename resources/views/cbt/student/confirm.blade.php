<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <title>Konfirmasi Ujian - {{ $exam->title }}</title>
    @include('partials.favicon')
    @vite('resources/css/app.css')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <img src="{{ isset($site_settings['school_logo']) ? asset('storage/' . $site_settings['school_logo']) : 'https://upload.wikimedia.org/wikipedia/commons/9/9c/Logo_of_Ministry_of_Education_and_Culture_of_Republic_of_Indonesia.svg' }}"
                    alt="Logo Sekolah" class="h-9 w-auto">
                <div>
                    <div class="font-bold text-slate-900 text-sm">{{ $site_settings['app_name'] ?? 'SIMS Sekolah' }}</div>
                    <div class="text-[11px] text-slate-500">CBT Ujian Online</div>
                </div>
            </div>
            <a href="{{ route('cbt.portal') }}" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-8">
        <div class="w-full max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-lg p-6 sm:p-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
                <div>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">{{ $exam->exam_type }}</span>
                    <h1 class="text-2xl font-bold text-slate-900 mt-1.5">Konfirmasi Data Peserta &amp; Tes</h1>
                </div>
                <div class="text-right">
                    <div class="text-xs text-slate-500">Token Ujian</div>
                    <div class="font-mono text-lg font-extrabold tracking-widest text-amber-600">{{ $exam->token }}</div>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/80">
                    <dt class="text-xs text-slate-500">Nama Peserta</dt>
                    <dd class="font-bold text-slate-900 mt-0.5">{{ $student->student_name }}</dd>
                </div>
                <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/80">
                    <dt class="text-xs text-slate-500">NIS &bull; Kelas</dt>
                    <dd class="font-bold text-slate-900 font-mono mt-0.5">{{ $student->nis }} &bull; {{ $student->classroom->name ?? '-' }}</dd>
                </div>
                <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/80">
                    <dt class="text-xs text-slate-500">Nama Ujian</dt>
                    <dd class="font-bold text-slate-900 mt-0.5">{{ $exam->title }}</dd>
                </div>
                <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/80">
                    <dt class="text-xs text-slate-500">Mata Pelajaran</dt>
                    <dd class="font-bold text-slate-900 mt-0.5">{{ $exam->subject->name ?? '-' }}</dd>
                </div>
                <div class="bg-blue-50 p-3.5 rounded-xl border border-blue-200/80 flex items-center gap-3">
                    <i class="fas fa-file-alt text-blue-600 text-xl"></i>
                    <div>
                        <dt class="text-xs text-blue-700">Jumlah Soal</dt>
                        <dd class="font-bold text-blue-950 text-base">{{ $exam->questions_count }} Butir Soal</dd>
                    </div>
                </div>
                <div class="bg-emerald-50 p-3.5 rounded-xl border border-emerald-200/80 flex items-center gap-3">
                    <i class="fas fa-clock text-emerald-600 text-xl"></i>
                    <div>
                        <dt class="text-xs text-emerald-700">Alokasi Waktu</dt>
                        <dd class="font-bold text-emerald-950 text-base">
                            {{ $attempt ? ceil($attempt->remaining_seconds / 60).' Menit Tersisa' : $exam->duration_minutes.' Menit' }}
                        </dd>
                    </div>
                </div>
            </dl>

            <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900 space-y-1.5">
                <div class="font-bold flex items-center gap-2">
                    <i class="fas fa-shield-alt text-amber-600"></i> Mode Kunci Layar &amp; Keamanan Ujian
                </div>
                <ul class="list-disc list-inside space-y-1">
                    <li>Ujian berjalan dalam <strong>Mode Kunci Layar Penuh (Fullscreen)</strong>; Anda tidak dapat keluar halaman sebelum ujian selesai.</li>
                    <li>Fitur <strong>salin teks (copy), klik kanan, cetak halaman, dan tombol kembali</strong> dinonaktifkan selama ujian berlangsung.</li>
                    <li>Waktu mulai berjalan saat tombol <strong>Mulai Kerjakan Ujian</strong> ditekan; jawaban tersimpan otomatis ke server.</li>
                    @if ($exam->max_tab_violations > 0)
                        <li>Dilarang berpindah tab/aplikasi atau keluar dari layar penuh (batas maksimal <strong>{{ $exam->max_tab_violations }}x</strong> sebelum dikunci otomatis oleh pengawas).</li>
                    @endif
                </ul>
            </div>

            <form method="POST" action="{{ route('cbt.start', $exam) }}" onsubmit="enterExamFullscreen()" class="flex flex-col sm:flex-row justify-end gap-3 pt-2">
                @csrf
                <a href="{{ route('cbt.portal') }}" class="px-5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold text-center">
                    Batal
                </a>
                <button type="submit"
                    class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-md flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fas fa-play-circle"></i>
                    {{ $attempt ? 'Lanjutkan Kerjakan Ujian' : 'Mulai Kerjakan Ujian' }}
                </button>
            </form>
        </div>
    </main>

    <script>
        function enterExamFullscreen() {
            try {
                if (/iPhone|iPod/i.test(navigator.userAgent)) return;
                const el = document.documentElement;
                if (!document.fullscreenElement) {
                    if (typeof el.requestFullscreen === 'function') {
                        el.requestFullscreen().catch(() => {});
                    } else if (typeof el.webkitRequestFullscreen === 'function') {
                        el.webkitRequestFullscreen();
                    }
                }
            } catch (e) {}
        }
    </script>
</body>
</html>
