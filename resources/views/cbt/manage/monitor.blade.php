@extends('layouts.app')

@section('title', 'Ruang Proktor Live CBT')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="rounded-2xl p-6 text-white shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-4"
        style="background: linear-gradient(135deg, #065f46 0%, #047857 100%); background-color: #065f46;">
        <div>
            <a href="{{ route($routePrefix.'.index') }}" class="inline-flex items-center gap-1.5 text-xs text-emerald-200 hover:text-white mb-2">
                <i class="fas fa-arrow-left"></i> Kembali ke Daftar Ujian
            </a>
            <h1 class="text-2xl font-bold">Ruang Proktor Live: {{ $exam->title }}</h1>
            <p class="text-emerald-100 text-sm mt-1">
                {{ $exam->subject->name ?? '-' }} &bull; {{ $exam->target_display }} &bull;
                Token Aktif: <span class="font-mono font-extrabold bg-white/20 px-2.5 py-0.5 rounded tracking-widest">{{ $exam->token }}</span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" onclick="refreshMonitor()"
                class="px-4 py-2.5 bg-white text-emerald-900 hover:bg-emerald-50 rounded-xl font-bold text-sm shadow transition flex items-center gap-2 cursor-pointer">
                <i class="fas fa-sync-alt" id="refreshIcon"></i> Refresh Data
            </button>
        </div>
    </div>

    {{-- Sub-nav Tabs --}}
    <div class="flex flex-wrap items-center gap-2 bg-white p-2 rounded-xl border border-gray-200 shadow-sm">
        <a href="{{ route($routePrefix.'.questions', $exam) }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-gray-600 hover:bg-gray-100">
            <i class="fas fa-list-ol mr-1"></i> Bank Soal
        </a>
        <a href="{{ route($routePrefix.'.monitor', $exam) }}" class="px-4 py-2 rounded-lg text-xs font-bold bg-emerald-700 text-white">
            <i class="fas fa-desktop mr-1"></i> Ruang Proktor Live
        </a>
        <a href="{{ route($routePrefix.'.results', $exam) }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-gray-600 hover:bg-gray-100">
            <i class="fas fa-award mr-1"></i> Nilai &amp; Analisis Butir
        </a>
        <span class="ml-auto text-xs text-gray-500 px-3">
            Auto-refresh setiap 15 detik &bull; Terakhir: <strong id="lastUpdatedAt">{{ now()->format('H:i:s') }}</strong>
        </span>
    </div>

    {{-- Summary Cards --}}
    @php $sum = $snapshot['summary']; @endphp
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-xs text-gray-500 font-medium">Total Peserta</p>
            <p id="sumTotal" class="text-2xl font-bold text-gray-900 mt-1">{{ $sum['total_eligible'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-blue-200 p-4 shadow-sm">
            <p class="text-xs text-blue-600 font-medium">Mengerjakan</p>
            <p id="sumProgress" class="text-2xl font-bold text-blue-700 mt-1">{{ $sum['in_progress'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-red-200 p-4 shadow-sm">
            <p class="text-xs text-red-600 font-medium">Terkunci (Tab)</p>
            <p id="sumLocked" class="text-2xl font-bold text-red-600 mt-1">{{ $sum['locked'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-emerald-200 p-4 shadow-sm">
            <p class="text-xs text-emerald-600 font-medium">Selesai</p>
            <p id="sumSubmitted" class="text-2xl font-bold text-emerald-700 mt-1">{{ $sum['submitted'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <p class="text-xs text-gray-500 font-medium">Belum Mulai</p>
            <p id="sumNotStarted" class="text-2xl font-bold text-gray-600 mt-1">{{ $sum['not_started'] }}</p>
        </div>
    </div>

    {{-- Tabel Peserta --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold text-gray-800 text-base">Daftar Status Peserta Ujian</h2>
            <div class="flex flex-wrap gap-2">
                <input type="text" id="filterSearch" oninput="applyMonitorFilter()" placeholder="Cari nama / NIS..."
                    class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <select id="filterStatus" onchange="applyMonitorFilter()"
                    class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs focus:outline-none">
                    <option value="all">Semua Status</option>
                    <option value="in_progress">Sedang Mengerjakan</option>
                    <option value="locked">Terkunci</option>
                    <option value="submitted">Selesai</option>
                    <option value="not_started">Belum Mulai</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 font-semibold border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3">Siswa</th>
                        <th class="px-5 py-3">Kelas</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-center">Progres</th>
                        <th class="px-5 py-3 text-center">Sisa Waktu</th>
                        <th class="px-5 py-3 text-center">Pelanggaran</th>
                        <th class="px-5 py-3 text-right">Kontrol Proktor</th>
                    </tr>
                </thead>
                <tbody id="monitorTableBody" class="divide-y divide-gray-100">
                    @foreach ($snapshot['rows'] as $row)
                        <tr class="monitor-row hover:bg-gray-50"
                            data-name="{{ strtolower($row['student_name'].' '.$row['nis']) }}"
                            data-status="{{ $row['status'] }}">
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-gray-900">{{ $row['student_name'] }}</div>
                                <div class="text-xs text-gray-500 font-mono">NIS: {{ $row['nis'] }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-700">{{ $row['classroom'] }}</td>
                            <td class="px-5 py-3.5 text-center">
                                @if ($row['status'] === 'in_progress')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">Mengerjakan</span>
                                @elseif ($row['status'] === 'locked')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">Terkunci</span>
                                @elseif ($row['status'] === 'submitted')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Selesai ({{ number_format($row['final_score'], 1) }})</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">Belum Mulai</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center text-xs font-mono">
                                {{ $row['answered_count'] }} / {{ $row['total_questions'] }}
                            </td>
                            <td class="px-5 py-3.5 text-center text-xs font-mono">
                                {{ gmdate('H:i:s', max(0, (int) $row['remaining_seconds'])) }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="px-2 py-0.5 rounded text-xs font-bold {{ $row['tab_violations'] > 0 ? 'bg-red-50 text-red-700' : 'text-gray-500' }}">
                                    {{ $row['tab_violations'] }}x
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($row['attempt_id'])
                                    <div class="inline-flex items-center gap-1">
                                        @if ($row['status'] === 'locked')
                                            <form action="{{ route($routePrefix.'.attempts.unlock', [$exam->id, $row['attempt_id']]) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold cursor-pointer">
                                                    <i class="fas fa-unlock mr-1"></i> Buka Kunci
                                                </button>
                                            </form>
                                        @endif
                                        @if ($row['status'] !== 'submitted')
                                            <form action="{{ route($routePrefix.'.attempts.finish', [$exam->id, $row['attempt_id']]) }}" method="POST"
                                                onsubmit="confirmAction(event, this, 'Paksa Selesai?', 'Ujian siswa ini akan langsung diselesaikan.', 'Ya, Selesaikan')" class="inline">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold cursor-pointer">
                                                    Selesaikan
                                                </button>
                                            </form>
                                        @endif
                                        <form action="{{ route($routePrefix.'.attempts.reset', [$exam->id, $row['attempt_id']]) }}" method="POST"
                                            onsubmit="confirmDelete(event, this)" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold cursor-pointer">
                                                Reset
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
    const monitorDataUrl = @json(route($routePrefix.'.monitor.data', $exam));
    const unlockUrlTemplate = @json(route($routePrefix.'.attempts.unlock', ['exam' => $exam->id, 'attempt' => '__AID__']));
    const finishUrlTemplate = @json(route($routePrefix.'.attempts.finish', ['exam' => $exam->id, 'attempt' => '__AID__']));
    const resetUrlTemplate = @json(route($routePrefix.'.attempts.reset', ['exam' => $exam->id, 'attempt' => '__AID__']));
    const csrfToken = @json(csrf_token());

    function applyMonitorFilter() {
        const search = document.getElementById('filterSearch').value.toLowerCase();
        const status = document.getElementById('filterStatus').value;
        document.querySelectorAll('.monitor-row').forEach(tr => {
            const matchText = tr.dataset.name.includes(search);
            const matchStatus = status === 'all' || tr.dataset.status === status;
            tr.classList.toggle('hidden', !(matchText && matchStatus));
        });
    }

    function formatDuration(sec) {
        const s = Math.max(0, parseInt(sec || 0, 10));
        const h = String(Math.floor(s / 3600)).padStart(2, '0');
        const m = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
        const r = String(s % 60).padStart(2, '0');
        return `${h}:${m}:${r}`;
    }

    function statusBadge(row) {
        if (row.status === 'in_progress') return '<span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">Mengerjakan</span>';
        if (row.status === 'locked') return '<span class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">Terkunci</span>';
        if (row.status === 'submitted') return `<span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Selesai (${Number(row.final_score).toFixed(1)})</span>`;
        return '<span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">Belum Mulai</span>';
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    }

    async function refreshMonitor() {
        const icon = document.getElementById('refreshIcon');
        icon.classList.add('fa-spin');
        try {
            const res = await fetch(monitorDataUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            document.getElementById('sumTotal').innerText = data.summary.total_eligible;
            document.getElementById('sumProgress').innerText = data.summary.in_progress;
            document.getElementById('sumLocked').innerText = data.summary.locked;
            document.getElementById('sumSubmitted').innerText = data.summary.submitted;
            document.getElementById('sumNotStarted').innerText = data.summary.not_started;

            const tbody = document.getElementById('monitorTableBody');
            tbody.innerHTML = data.rows.map(row => {
                let actions = '<span class="text-xs text-gray-400">-</span>';
                if (row.attempt_id) {
                    const unlockBtn = row.status === 'locked'
                        ? `<form action="${unlockUrlTemplate.replace('__AID__', row.attempt_id)}" method="POST" class="inline"><input type="hidden" name="_token" value="${csrfToken}"><button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold cursor-pointer"><i class="fas fa-unlock mr-1"></i> Buka Kunci</button></form>`
                        : '';
                    const finishBtn = row.status !== 'submitted'
                        ? `<form action="${finishUrlTemplate.replace('__AID__', row.attempt_id)}" method="POST" class="inline"><input type="hidden" name="_token" value="${csrfToken}"><button type="submit" class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold cursor-pointer">Selesaikan</button></form>`
                        : '';
                    const resetBtn = `<form action="${resetUrlTemplate.replace('__AID__', row.attempt_id)}" method="POST" onsubmit="confirmDelete(event, this)" class="inline"><input type="hidden" name="_token" value="${csrfToken}"><input type="hidden" name="_method" value="DELETE"><button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold cursor-pointer">Reset</button></form>`;
                    actions = `<div class="inline-flex items-center gap-1">${unlockBtn}${finishBtn}${resetBtn}</div>`;
                }
                return `<tr class="monitor-row hover:bg-gray-50" data-name="${escapeHtml((row.student_name + ' ' + row.nis).toLowerCase())}" data-status="${escapeHtml(row.status)}">
                    <td class="px-5 py-3.5"><div class="font-bold text-gray-900">${escapeHtml(row.student_name)}</div><div class="text-xs text-gray-500 font-mono">NIS: ${escapeHtml(row.nis)}</div></td>
                    <td class="px-5 py-3.5 text-xs text-gray-700">${escapeHtml(row.classroom)}</td>
                    <td class="px-5 py-3.5 text-center">${statusBadge(row)}</td>
                    <td class="px-5 py-3.5 text-center text-xs font-mono">${row.answered_count} / ${row.total_questions}</td>
                    <td class="px-5 py-3.5 text-center text-xs font-mono">${formatDuration(row.remaining_seconds)}</td>
                    <td class="px-5 py-3.5 text-center"><span class="px-2 py-0.5 rounded text-xs font-bold ${row.tab_violations > 0 ? 'bg-red-50 text-red-700' : 'text-gray-500'}">${row.tab_violations}x</span></td>
                    <td class="px-5 py-3.5 text-right">${actions}</td>
                </tr>`;
            }).join('');

            applyMonitorFilter();
            document.getElementById('lastUpdatedAt').innerText = new Date().toLocaleTimeString('id-ID');
        } finally {
            icon.classList.remove('fa-spin');
        }
    }

    setInterval(refreshMonitor, 15000);
</script>
@endpush
