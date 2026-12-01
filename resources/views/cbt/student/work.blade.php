<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <title>Ujian Berlangsung - {{ $exam->title }}</title>
    @include('partials.favicon')
    @vite('resources/css/app.css')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; user-select: none; }
        textarea, input { user-select: text; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col">

    {{-- Top Exam Bar --}}
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="font-bold text-slate-900 text-sm sm:text-base truncate">{{ $exam->title }}</h1>
                <p class="text-[11px] text-slate-500 truncate">
                    {{ $student->student_name }} ({{ $student->nis }}) &bull; {{ $exam->subject->name ?? '-' }}
                </p>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <div class="hidden sm:flex items-center border border-slate-200 rounded-lg overflow-hidden text-xs font-bold">
                    <button type="button" onclick="setFontScale('sm')" class="px-2.5 py-1.5 hover:bg-slate-100 cursor-pointer">A-</button>
                    <button type="button" onclick="setFontScale('base')" class="px-2.5 py-1.5 hover:bg-slate-100 border-x border-slate-200 cursor-pointer">A</button>
                    <button type="button" onclick="setFontScale('lg')" class="px-2.5 py-1.5 hover:bg-slate-100 cursor-pointer">A+</button>
                </div>

                <button type="button" onclick="toggleFullscreen()" title="Layar Penuh"
                    class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">
                    <i class="fas fa-expand"></i>
                </button>

                <div class="px-3 py-1.5 rounded-xl bg-blue-900 text-white font-mono font-bold text-sm sm:text-base flex items-center gap-2">
                    <i class="far fa-clock text-amber-300"></i>
                    <span id="timerDisplay">--:--</span>
                </div>
            </div>
        </div>
    </header>

    {{-- Lock Overlay if locked --}}
    <div id="lockedOverlay" class="{{ $attempt->status === 'locked' ? 'flex' : 'hidden' }} fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-8 text-center space-y-4 shadow-2xl">
            <div class="w-16 h-16 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto text-3xl">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h2 class="text-xl font-bold text-slate-900">Ujian Terkunci Sementara</h2>
            <p class="text-sm text-slate-600">
                Sistem mendeteksi perpindahan tab atau jendela melewati batas ({{ $exam->max_tab_violations }}x).
                Silakan hubungi pengawas/proktor untuk membuka kunci ujian Anda, lalu klik tombol cek status di bawah.
            </p>
            <button type="button" onclick="window.location.reload()"
                class="w-full py-3 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold text-sm cursor-pointer">
                <i class="fas fa-sync-alt mr-1"></i> Cek Status Pembukaan Kunci
            </button>
        </div>
    </div>

    {{-- Main Workspace --}}
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 grid grid-cols-1 lg:grid-cols-4 gap-6 items-start">
        {{-- Question Card --}}
        <section class="lg:col-span-3 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-7 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div class="flex items-center gap-2.5">
                    <span id="qBadgeNumber" class="px-3 py-1 rounded-lg bg-blue-700 text-white font-bold text-sm">Soal No. 1</span>
                    <span id="qBadgeType" class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold">Pilihan Ganda</span>
                </div>
                <span id="syncIndicator" class="text-xs text-emerald-600 font-medium">
                    <i class="fas fa-check-circle mr-1"></i> Tersimpan
                </span>
            </div>

            <div id="questionContainer" class="space-y-5 text-base"></div>

            {{-- Bottom Controls --}}
            <div class="pt-5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <button type="button" id="btnPrev" onclick="goToQuestion(currentIdx - 1)"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold cursor-pointer disabled:opacity-40">
                    <i class="fas fa-chevron-left mr-1"></i> Sebelumnya
                </button>

                <button type="button" id="btnDoubt" onclick="toggleDoubtful()"
                    class="px-4 py-2.5 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-sm font-bold cursor-pointer">
                    <i class="fas fa-flag mr-1"></i> Ragu-ragu
                </button>

                <div class="flex items-center gap-2">
                    <button type="button" id="btnNext" onclick="goToQuestion(currentIdx + 1)"
                        class="px-4 py-2.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-sm font-bold cursor-pointer">
                        Selanjutnya <i class="fas fa-chevron-right ml-1"></i>
                    </button>
                    <button type="button" id="btnFinish" onclick="confirmSubmitExam()"
                        class="hidden px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow cursor-pointer">
                        <i class="fas fa-paper-plane mr-1"></i> Selesai &amp; Kumpul
                    </button>
                </div>
            </div>
        </section>

        {{-- Question Navigator Sidebar --}}
        <aside class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4 lg:sticky lg:top-22">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-slate-800 text-sm">Navigasi Soal</h2>
                <span id="answeredSummary" class="text-xs font-bold text-blue-700">0 / {{ $questions->count() }}</span>
            </div>

            <div id="navGrid" class="grid grid-cols-5 gap-2"></div>

            <div class="pt-3 border-t border-slate-100 space-y-1.5 text-[11px] text-slate-500">
                <div class="flex items-center gap-2"><span class="w-3 h-3 rounded bg-emerald-600 inline-block"></span> Sudah Dijawab</div>
                <div class="flex items-center gap-2"><span class="w-3 h-3 rounded bg-amber-400 inline-block"></span> Ragu-ragu</div>
                <div class="flex items-center gap-2"><span class="w-3 h-3 rounded bg-slate-200 inline-block"></span> Belum Dijawab</div>
            </div>

            <button type="button" onclick="confirmSubmitExam()"
                class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow cursor-pointer">
                <i class="fas fa-check-double mr-1"></i> Selesaikan Ujian
            </button>
        </aside>
    </main>

    <form id="submitExamForm" method="POST" action="{{ route('cbt.submit', $exam) }}" class="hidden">
        @csrf
        <input type="hidden" name="answers_json" id="submitAnswersInput">
        <input type="hidden" name="remaining_seconds" id="submitRemainingInput">
    </form>

@php
    $serializedQuestions = $questions->map(function ($q) {
        return [
            'id' => $q->id,
            'number' => $q->question_number,
            'type' => $q->question_type,
            'type_label' => $q->type_label,
            'text' => $q->question_text,
            'image_url' => $q->image_url,
            'options' => $q->options,
        ];
    })->values();
@endphp

<script>
    const questions = @json($serializedQuestions);
    const examId = {{ $exam->id }};
    const studentId = {{ $student->id }};
    const shuffleOptions = @json((bool) $exam->shuffle_options);
    const maxTabViolations = {{ (int) $exam->max_tab_violations }};
    const syncUrl = @json(route('cbt.sync', $exam));
    const csrfToken = @json(csrf_token());
    const storageKey = `cbt_attempt_${examId}_${studentId}`;

    let answers = @json($attempt->answers ?? (object) []);
    let doubtful = @json($attempt->doubtful ?? (object) []);
    let remainingSeconds = {{ (int) $attempt->remaining_seconds }};
    let tabViolations = {{ (int) $attempt->tab_violations }};
    let attemptStatus = @json($attempt->status);
    let currentIdx = 0;
    let fontScale = 'base';
    let isDirty = false;
    let isSubmitting = false;

    // Restore fresher unsynced localStorage if present
    try {
        const saved = localStorage.getItem(storageKey);
        if (saved) {
            const parsed = JSON.parse(saved);
            if (parsed && parsed.answers) {
                answers = Object.assign({}, answers, parsed.answers);
            }
            if (parsed && parsed.doubtful) {
                doubtful = Object.assign({}, doubtful, parsed.doubtful);
            }
        }
    } catch (e) {}

    function seededShuffleArray(arr, seed) {
        const copy = arr.slice();
        let s = seed >>> 0;
        for (let i = copy.length - 1; i > 0; i--) {
            s = (s * 1664525 + 1013904223) >>> 0;
            const j = s % (i + 1);
            [copy[i], copy[j]] = [copy[j], copy[i]];
        }
        return copy;
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    }

    function isQuestionAnswered(qId) {
        const val = answers[String(qId)];
        if (val === undefined || val === null || val === '') return false;
        if (Array.isArray(val)) return val.length > 0;
        if (typeof val === 'object') return Object.values(val).some(v => v !== undefined && v !== null && String(v).trim() !== '');
        return String(val).trim().length > 0;
    }

    function setFontScale(scale) {
        fontScale = scale;
        const container = document.getElementById('questionContainer');
        container.classList.remove('text-sm', 'text-base', 'text-lg');
        container.classList.add(scale === 'sm' ? 'text-sm' : (scale === 'lg' ? 'text-lg' : 'text-base'));
    }

    function toggleFullscreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen?.().catch(() => {});
        } else {
            document.exitFullscreen?.().catch(() => {});
        }
    }

    function saveLocal() {
        isDirty = true;
        try {
            localStorage.setItem(storageKey, JSON.stringify({ answers, doubtful }));
        } catch (e) {}
        document.getElementById('syncIndicator').innerHTML = '<i class="fas fa-clock text-amber-500 mr-1"></i> Menyimpan...';
    }

    async function syncServer(force = false) {
        if (attemptStatus !== 'in_progress' || isSubmitting) return;
        if (!force && !isDirty) return;

        try {
            const res = await fetch(syncUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    answers,
                    doubtful,
                    remaining_seconds: remainingSeconds,
                    tab_violations: tabViolations
                })
            });

            if (res.ok) {
                const data = await res.json();
                isDirty = false;
                attemptStatus = data.status;
                if (data.status === 'locked') {
                    document.getElementById('lockedOverlay').classList.remove('hidden');
                    document.getElementById('lockedOverlay').classList.add('flex');
                } else if (data.status === 'submitted') {
                    window.location.reload();
                }
                document.getElementById('syncIndicator').innerHTML = '<i class="fas fa-check-circle text-emerald-600 mr-1"></i> Tersimpan';
            }
        } catch (e) {
            document.getElementById('syncIndicator').innerHTML = '<i class="fas fa-wifi text-red-500 mr-1"></i> Offline (Tersimpan Lokal)';
        }
    }

    function renderNavigator() {
        const grid = document.getElementById('navGrid');
        let answeredCount = 0;

        grid.innerHTML = questions.map((q, idx) => {
            const answered = isQuestionAnswered(q.id);
            if (answered) answeredCount++;
            const isDoubt = !!doubtful[String(q.id)];
            const isCurrent = idx === currentIdx;

            let cls = 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200';
            if (isDoubt) cls = 'bg-amber-400 text-amber-950 border-amber-500';
            else if (answered) cls = 'bg-emerald-600 text-white border-emerald-700';

            if (isCurrent) cls += ' ring-2 ring-blue-600 ring-offset-1';

            return `<button type="button" onclick="goToQuestion(${idx})"
                class="h-9 rounded-lg border font-bold text-xs cursor-pointer transition ${cls}">${idx + 1}</button>`;
        }).join('');

        document.getElementById('answeredSummary').innerText = `${answeredCount} / ${questions.length}`;
    }

    function renderQuestion() {
        if (!questions.length) return;
        const q = questions[currentIdx];
        const qKey = String(q.id);
        const currentAns = answers[qKey];

        document.getElementById('qBadgeNumber').innerText = `Soal No. ${currentIdx + 1} dari ${questions.length}`;
        document.getElementById('qBadgeType').innerText = q.type_label;

        const prevBtn = document.getElementById('btnPrev');
        const nextBtn = document.getElementById('btnNext');
        const finishBtn = document.getElementById('btnFinish');
        prevBtn.disabled = currentIdx === 0;
        const isLast = currentIdx === questions.length - 1;
        nextBtn.classList.toggle('hidden', isLast);
        finishBtn.classList.toggle('hidden', !isLast);

        const doubtBtn = document.getElementById('btnDoubt');
        doubtBtn.classList.toggle('ring-2', !!doubtful[qKey]);
        doubtBtn.classList.toggle('ring-amber-500', !!doubtful[qKey]);

        let html = `<div class="leading-relaxed text-slate-800 whitespace-pre-line font-medium">${escapeHtml(q.text)}</div>`;
        if (q.image_url) {
            html += `<div><img src="${escapeHtml(q.image_url)}" alt="Gambar Soal" class="max-h-72 rounded-xl border border-slate-200"></div>`;
        }

        if (q.type === 'PG' || q.type === 'PGK') {
            let opts = Array.isArray(q.options) ? q.options : [];
            if (shuffleOptions && opts.length > 1) {
                opts = seededShuffleArray(opts, studentId * 131 + q.id);
            }
            const selectedArr = Array.isArray(currentAns) ? currentAns : [];

            html += `<div class="space-y-2.5 pt-2">`;
            opts.forEach(opt => {
                const code = opt.code;
                const checked = q.type === 'PG' ? currentAns === code : selectedArr.includes(code);
                html += `<label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition ${checked ? 'bg-blue-50 border-blue-500 text-blue-950' : 'bg-white border-slate-200 hover:bg-slate-50'}">
                    <input type="${q.type === 'PG' ? 'radio' : 'checkbox'}" name="q_${q.id}" value="${escapeHtml(code)}" ${checked ? 'checked' : ''}
                        onchange="handleOptionChange(${q.id}, '${q.type}', '${escapeHtml(code)}', this.checked)"
                        class="mt-1 shrink-0">
                    <span><strong class="mr-1.5">${escapeHtml(code)}.</strong>${escapeHtml(opt.text)}</span>
                </label>`;
            });
            html += `</div>`;
        } else if (q.type === 'BS') {
            const items = (q.options && q.options.items) ? q.options.items : [];
            const valMap = (currentAns && typeof currentAns === 'object') ? currentAns : {};
            html += `<div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="px-4 py-2.5">Pernyataan</th><th class="px-3 py-2.5 text-center w-24">Benar</th><th class="px-3 py-2.5 text-center w-24">Salah</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">`;
            items.forEach(item => {
                const chosen = valMap[item.id] || '';
                html += `<tr>
                    <td class="px-4 py-3">${escapeHtml(item.statement)}</td>
                    <td class="px-3 py-3 text-center"><input type="radio" name="bs_${q.id}_${escapeHtml(item.id)}" value="B" ${chosen === 'B' ? 'checked' : ''} onchange="handleMapChange(${q.id}, '${escapeHtml(item.id)}', 'B')"></td>
                    <td class="px-3 py-3 text-center"><input type="radio" name="bs_${q.id}_${escapeHtml(item.id)}" value="S" ${chosen === 'S' ? 'checked' : ''} onchange="handleMapChange(${q.id}, '${escapeHtml(item.id)}', 'S')"></td>
                </tr>`;
            });
            html += `</tbody></table></div>`;
        } else if (q.type === 'MENJODOHKAN') {
            const premises = q.options?.premises || [];
            let responses = q.options?.responses || [];
            if (shuffleOptions && responses.length > 1) {
                responses = seededShuffleArray(responses, studentId * 97 + q.id);
            }
            const valMap = (currentAns && typeof currentAns === 'object') ? currentAns : {};
            html += `<div class="space-y-3">`;
            premises.forEach(prem => {
                const chosen = valMap[prem.id] || '';
                html += `<div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <span class="font-medium text-slate-800">${escapeHtml(prem.text)}</span>
                    <select onchange="handleMapChange(${q.id}, '${escapeHtml(prem.id)}', this.value)"
                        class="px-3 py-2 border border-slate-300 rounded-lg bg-white text-sm font-medium min-w-[200px]">
                        <option value="">-- Pilih Pasangan --</option>
                        ${responses.map(r => `<option value="${escapeHtml(r.id)}" ${chosen === r.id ? 'selected' : ''}>${escapeHtml(r.text)}</option>`).join('')}
                    </select>
                </div>`;
            });
            html += `</div>`;
        } else {
            const textVal = typeof currentAns === 'string' ? currentAns : '';
            html += `<div>
                <textarea rows="6" placeholder="Ketik jawaban uraian Anda di sini..."
                    oninput="handleEssayChange(${q.id}, this.value)"
                    class="w-full p-4 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">${escapeHtml(textVal)}</textarea>
            </div>`;
        }

        document.getElementById('questionContainer').innerHTML = html;
        renderNavigator();
    }

    function handleOptionChange(qId, type, code, checked) {
        const key = String(qId);
        if (type === 'PG') {
            answers[key] = code;
        } else {
            const arr = Array.isArray(answers[key]) ? answers[key].slice() : [];
            if (checked && !arr.includes(code)) arr.push(code);
            if (!checked) {
                const idx = arr.indexOf(code);
                if (idx >= 0) arr.splice(idx, 1);
            }
            answers[key] = arr;
        }
        saveLocal();
        renderQuestion();
    }

    function handleMapChange(qId, itemId, val) {
        const key = String(qId);
        const current = (answers[key] && typeof answers[key] === 'object' && !Array.isArray(answers[key]))
            ? Object.assign({}, answers[key])
            : {};
        current[itemId] = val;
        answers[key] = current;
        saveLocal();
        renderNavigator();
    }

    function handleEssayChange(qId, val) {
        answers[String(qId)] = val;
        saveLocal();
        renderNavigator();
    }

    function toggleDoubtful() {
        const q = questions[currentIdx];
        if (!q) return;
        const key = String(q.id);
        doubtful[key] = !doubtful[key];
        saveLocal();
        renderQuestion();
    }

    function goToQuestion(idx) {
        if (idx < 0 || idx >= questions.length) return;
        currentIdx = idx;
        renderQuestion();
        syncServer(false);
    }

    function updateTimerUi() {
        const s = Math.max(0, remainingSeconds);
        const h = Math.floor(s / 3600);
        const m = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
        const r = String(s % 60).padStart(2, '0');
        document.getElementById('timerDisplay').innerText = h > 0 ? `${String(h).padStart(2, '0')}:${m}:${r}` : `${m}:${r}`;
    }

    function submitFinalExam() {
        if (isSubmitting || attemptStatus === 'locked') return;
        isSubmitting = true;
        try { localStorage.removeItem(storageKey); } catch (e) {}
        document.getElementById('submitAnswersInput').value = JSON.stringify(answers);
        document.getElementById('submitRemainingInput').value = remainingSeconds;
        document.getElementById('submitExamForm').submit();
    }

    function confirmSubmitExam() {
        const unanswered = questions.filter(q => !isQuestionAnswered(q.id)).length;
        const msg = unanswered > 0
            ? `Masih ada ${unanswered} soal yang belum dijawab. Yakin ingin mengumpulkan ujian sekarang?`
            : 'Semua soal sudah terjawab. Yakin ingin menyelesaikan dan mengumpulkan ujian?';

        Swal.fire({
            title: 'Kumpulkan Ujian?',
            text: msg,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#059669',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Kumpulkan',
            cancelButtonText: 'Cek Lagi'
        }).then(result => {
            if (result.isConfirmed) {
                submitFinalExam();
            }
        });
    }

    // Countdown timer & periodic sync
    updateTimerUi();
    setInterval(() => {
        if (attemptStatus !== 'in_progress' || isSubmitting) return;
        if (remainingSeconds > 0) {
            remainingSeconds--;
            updateTimerUi();
        }
        if (remainingSeconds <= 0) {
            submitFinalExam();
        }
    }, 1000);

    setInterval(() => syncServer(false), 30000);

    // Anti-cheat tab switch detection
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && maxTabViolations > 0 && attemptStatus === 'in_progress' && !isSubmitting) {
            tabViolations++;
            saveLocal();
            syncServer(true);
            if (tabViolations < maxTabViolations) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan Pengawas!',
                    text: `Anda terdeteksi meninggalkan halaman ujian (${tabViolations}/${maxTabViolations}). Jika mencapai ${maxTabViolations}x, ujian otomatis terkunci.`,
                    confirmButtonColor: '#d97706'
                });
            }
        }
    });

    renderQuestion();
</script>
</body>
</html>
