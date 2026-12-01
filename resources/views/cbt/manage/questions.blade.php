@extends('layouts.app')

@section('title', 'Bank Soal CBT')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="rounded-2xl p-6 text-white shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-4"
        style="background: linear-gradient(135deg, #1e1b4b 0%, #1e3a8a 100%); background-color: #1e3a8a;">
        <div>
            <a href="{{ route($routePrefix.'.index') }}" class="inline-flex items-center gap-1.5 text-xs text-blue-200 hover:text-white mb-2">
                <i class="fas fa-arrow-left"></i> Kembali ke Daftar Ujian
            </a>
            <h1 class="text-2xl font-bold">{{ $exam->title }}</h1>
            <p class="text-blue-100 text-sm mt-1">
                {{ $exam->subject->name ?? '-' }} &bull; {{ $exam->target_display }} &bull;
                Token: <span class="font-mono font-bold bg-white/15 px-2 py-0.5 rounded">{{ $exam->token }}</span> &bull;
                Total: <strong>{{ $questions->count() }} Soal</strong>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" onclick="openImportModal()"
                class="px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl font-bold text-sm shadow transition flex items-center gap-2 cursor-pointer">
                <i class="fas fa-file-import"></i> Import Soal (CSV / Word / Teks)
            </button>
            <button type="button" onclick="openQuestionModal()"
                class="px-4 py-2.5 bg-white text-blue-900 hover:bg-blue-50 rounded-xl font-bold text-sm shadow transition flex items-center gap-2 cursor-pointer">
                <i class="fas fa-plus-circle"></i> Tambah Soal Manual
            </button>
        </div>
    </div>

    {{-- Sub-nav Tabs --}}
    <div class="flex flex-wrap items-center gap-2 bg-white p-2 rounded-xl border border-gray-200 shadow-sm">
        <a href="{{ route($routePrefix.'.questions', $exam) }}" class="px-4 py-2 rounded-lg text-xs font-bold bg-blue-700 text-white">
            <i class="fas fa-list-ol mr-1"></i> Bank Soal ({{ $questions->count() }})
        </a>
        <a href="{{ route($routePrefix.'.monitor', $exam) }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-gray-600 hover:bg-gray-100">
            <i class="fas fa-desktop mr-1"></i> Ruang Proktor Live
        </a>
        <a href="{{ route($routePrefix.'.results', $exam) }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-gray-600 hover:bg-gray-100">
            <i class="fas fa-award mr-1"></i> Nilai &amp; Analisis Butir
        </a>
        <a href="{{ route($routePrefix.'.template') }}" class="ml-auto px-3 py-2 rounded-lg text-xs font-semibold text-blue-600 hover:bg-blue-50">
            <i class="fas fa-download mr-1"></i> Download Template CSV
        </a>
    </div>

    {{-- Daftar Soal --}}
    <div class="space-y-4">
        @forelse ($questions as $q)
            <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-3 mb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-blue-700 text-white font-bold text-sm flex items-center justify-center">
                            {{ $q->question_number }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                            {{ $q->type_label }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-100">
                            Bobot: {{ $q->weight }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick='openEditQuestionModal(@json($q))'
                            class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold cursor-pointer">
                            <i class="fas fa-edit mr-1"></i> Edit
                        </button>
                        <form action="{{ route($routePrefix.'.questions.destroy', [$exam, $q]) }}" method="POST"
                            onsubmit="confirmDelete(event, this)" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold cursor-pointer">
                                <i class="fas fa-trash mr-1"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>

                <div class="text-sm text-gray-800 leading-relaxed whitespace-pre-line">{{ $q->question_text }}</div>

                @if ($q->image_url)
                    <div class="mt-3">
                        <img src="{{ $q->image_url }}" alt="Lampiran soal" class="max-h-56 rounded-xl border border-gray-200">
                    </div>
                @endif

                {{-- Render Options & Answer Key --}}
                <div class="mt-4 pt-3 border-t border-gray-100 text-xs space-y-1.5">
                    @if ($q->question_type === 'PG' || $q->question_type === 'PGK')
                        @php
                            $keys = is_array($q->answer_key) ? $q->answer_key : [$q->answer_key];
                        @endphp
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach (($q->options ?? []) as $opt)
                                @php $isKey = in_array($opt['code'] ?? '', $keys, true); @endphp
                                <div class="px-3 py-2 rounded-lg border {{ $isKey ? 'bg-emerald-50 border-emerald-300 text-emerald-900 font-semibold' : 'bg-gray-50 border-gray-200 text-gray-700' }}">
                                    <span class="font-bold mr-1">{{ $opt['code'] ?? '' }}.</span> {{ $opt['text'] ?? '' }}
                                    @if ($isKey)
                                        <span class="ml-1 text-emerald-600 font-bold">(Kunci)</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @elseif ($q->question_type === 'BS')
                        @php
                            $bsItems = $q->options['items'] ?? [];
                            $bsKeys = is_array($q->answer_key) ? $q->answer_key : [];
                        @endphp
                        @foreach ($bsItems as $item)
                            <div class="flex items-center justify-between px-3 py-2 rounded-lg bg-gray-50 border border-gray-200">
                                <span>{{ $item['statement'] ?? '' }}</span>
                                <span class="px-2 py-0.5 rounded font-bold {{ ($bsKeys[$item['id']] ?? 'B') === 'B' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ ($bsKeys[$item['id']] ?? 'B') === 'B' ? 'Benar' : 'Salah' }}
                                </span>
                            </div>
                        @endforeach
                    @elseif ($q->question_type === 'MENJODOHKAN')
                        @php
                            $premises = $q->options['premises'] ?? [];
                            $responses = collect($q->options['responses'] ?? [])->keyBy('id');
                            $matchKeys = is_array($q->answer_key) ? $q->answer_key : [];
                        @endphp
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach ($premises as $prem)
                                @php $respId = $matchKeys[$prem['id']] ?? ''; @endphp
                                <div class="px-3 py-2 rounded-lg bg-gray-50 border border-gray-200 flex items-center justify-between gap-2">
                                    <span class="font-medium">{{ $prem['text'] ?? '' }}</span>
                                    <i class="fas fa-arrow-right text-gray-400"></i>
                                    <span class="font-bold text-emerald-700">{{ $responses[$respId]['text'] ?? '-' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-3 py-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-900">
                            <strong>Rubrik / Kata Kunci Uraian:</strong> {{ is_string($q->answer_key) ? $q->answer_key : '-' }}
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-gray-200 p-12 text-center text-gray-400">
                <i class="fas fa-file-alt text-3xl mb-2 block text-gray-300"></i>
                Bank soal masih kosong. Tambahkan soal secara manual atau import dari file CSV / Word (.docx) / paste teks.
            </div>
        @endforelse
    </div>
</div>

{{-- Modal Tambah / Edit Soal --}}
<div id="questionModal" class="fixed inset-0 bg-black/60 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-gray-50 rounded-t-2xl">
            <h3 id="questionModalTitle" class="text-lg font-bold text-gray-800">Tambah Soal CBT</h3>
            <button type="button" onclick="closeQuestionModal()" class="text-gray-400 hover:text-gray-700 p-1 cursor-pointer">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <form id="questionForm" method="POST" action="{{ route($routePrefix.'.questions.store', $exam) }}" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="questionFormMethod" value="POST">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Nomor Soal</label>
                    <input type="number" name="question_number" id="q_number" min="1" value="{{ ($questions->max('question_number') ?? 0) + 1 }}"
                        class="w-full px-3.5 py-2 border border-gray-300 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Tipe Soal <span class="text-red-500">*</span></label>
                    <select name="question_type" id="q_type" onchange="switchQuestionTypeFields()"
                        class="w-full px-3.5 py-2 border border-gray-300 rounded-xl text-sm font-semibold">
                        <option value="PG">Pilihan Ganda (PG)</option>
                        <option value="PGK">PG Kompleks (Multi Jawaban)</option>
                        <option value="BS">Benar / Salah (BS)</option>
                        <option value="MENJODOHKAN">Menjodohkan</option>
                        <option value="URAIAN">Uraian / Esai</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Bobot Nilai <span class="text-red-500">*</span></label>
                    <input type="number" name="weight" id="q_weight" value="1" min="0.5" step="0.5" required
                        class="w-full px-3.5 py-2 border border-gray-300 rounded-xl text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Pertanyaan / Stimulus <span class="text-red-500">*</span></label>
                <textarea name="question_text" id="q_text" rows="4" required placeholder="Tulis pertanyaan di sini..."
                    class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Gambar Pendukung (Opsional, maks 2MB)</label>
                <input type="file" name="image" accept="image/*" class="text-xs text-gray-600">
            </div>

            {{-- Panel PG / PGK --}}
            <div id="panel_pg_pgk" class="space-y-3 bg-gray-50 p-4 rounded-xl border border-gray-200">
                <p class="text-xs font-bold text-gray-700 uppercase">Opsi Jawaban &amp; Kunci</p>
                @foreach (['A', 'B', 'C', 'D', 'E'] as $code)
                    <div class="flex items-center gap-2">
                        <span class="w-7 text-center font-bold text-sm text-gray-700">{{ $code }}.</span>
                        <input type="text" name="options_pg[{{ $code }}]" id="opt_pg_{{ $code }}"
                            placeholder="Teks pilihan {{ $code }}{{ $code === 'E' ? ' (opsional)' : '' }}"
                            class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <label class="pg-single-key flex items-center gap-1 text-xs font-semibold text-emerald-700 shrink-0 cursor-pointer">
                            <input type="radio" name="key_pg" value="{{ $code }}" id="key_pg_{{ $code }}" {{ $code === 'A' ? 'checked' : '' }}>
                            Kunci
                        </label>
                        <label class="pg-multi-key hidden items-center gap-1 text-xs font-semibold text-emerald-700 shrink-0 cursor-pointer">
                            <input type="checkbox" name="key_pgk[]" value="{{ $code }}" id="key_pgk_{{ $code }}">
                            Benar
                        </label>
                    </div>
                @endforeach
            </div>

            {{-- Panel BS --}}
            <div id="panel_bs" class="hidden space-y-3 bg-gray-50 p-4 rounded-xl border border-gray-200">
                <p class="text-xs font-bold text-gray-700 uppercase">Daftar Pernyataan Benar / Salah</p>
                @for ($i = 0; $i < 4; $i++)
                    <div class="flex items-center gap-2">
                        <input type="text" name="bs_statements[{{ $i }}]" id="bs_stmt_{{ $i }}"
                            placeholder="Pernyataan {{ $i + 1 }}{{ $i >= 2 ? ' (opsional)' : '' }}"
                            class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <select name="bs_keys[{{ $i }}]" id="bs_key_{{ $i }}"
                            class="px-3 py-2 border border-gray-300 rounded-lg text-xs font-bold bg-white">
                            <option value="B">Benar (B)</option>
                            <option value="S">Salah (S)</option>
                        </select>
                    </div>
                @endfor
            </div>

            {{-- Panel Menjodohkan --}}
            <div id="panel_match" class="hidden space-y-3 bg-gray-50 p-4 rounded-xl border border-gray-200">
                <p class="text-xs font-bold text-gray-700 uppercase">Pasangan Premis &amp; Jawaban Tepat (Otomatis Diacak Saat Ujian)</p>
                @for ($i = 0; $i < 4; $i++)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <input type="text" name="match_premises[{{ $i }}]" id="match_prem_{{ $i }}"
                            placeholder="Premis {{ $i + 1 }}{{ $i >= 2 ? ' (opsional)' : '' }}"
                            class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <input type="text" name="match_responses[{{ $i }}]" id="match_resp_{{ $i }}"
                            placeholder="Pasangan benar {{ $i + 1 }}"
                            class="px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                    </div>
                @endfor
            </div>

            {{-- Panel Uraian --}}
            <div id="panel_uraian" class="hidden space-y-2 bg-gray-50 p-4 rounded-xl border border-gray-200">
                <label class="block text-xs font-bold text-gray-700 uppercase">Pedoman Penskoran / Kunci Jawaban Uraian</label>
                <textarea name="key_uraian" id="q_key_uraian" rows="3" placeholder="Tuliskan rubrik atau kunci jawaban untuk panduan koreksi guru..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeQuestionModal()"
                    class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-sm font-bold shadow cursor-pointer">
                    <i class="fas fa-save mr-1"></i> Simpan Soal
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Import Soal --}}
<div id="importModal" class="fixed inset-0 bg-black/60 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-gray-50 rounded-t-2xl">
            <h3 class="text-lg font-bold text-gray-800">Import Bank Soal CBT</h3>
            <button type="button" onclick="closeImportModal()" class="text-gray-400 hover:text-gray-700 p-1 cursor-pointer">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <form method="POST" action="{{ route($routePrefix.'.questions.import', $exam) }}" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Pilih Metode Import</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-2 p-3 rounded-xl border border-gray-200 bg-gray-50 cursor-pointer text-sm font-semibold">
                        <input type="radio" name="import_mode" value="file" checked onchange="toggleImportMode('file')">
                        <span>Upload File CSV / Word (.docx)</span>
                    </label>
                    <label class="flex items-center gap-2 p-3 rounded-xl border border-gray-200 bg-gray-50 cursor-pointer text-sm font-semibold">
                        <input type="radio" name="import_mode" value="text" onchange="toggleImportMode('text')">
                        <span>Paste Teks Soal Langsung</span>
                    </label>
                </div>
            </div>

            <div id="import_file_panel" class="space-y-2">
                <label class="block text-xs font-bold text-gray-700 uppercase">File CSV atau Word (.docx)</label>
                <input type="file" name="file" accept=".csv,.txt,.docx"
                    class="w-full px-3 py-2 border border-gray-300 rounded-xl text-sm">
                <p class="text-xs text-gray-500">
                    Gunakan <a href="{{ route($routePrefix.'.template') }}" class="text-blue-600 font-semibold underline">Template CSV</a> atau upload file Word `.docx` berformat nomor soal (`1. ... A. ... B. ... Kunci: A`).
                </p>
            </div>

            <div id="import_text_panel" class="hidden space-y-2">
                <label class="block text-xs font-bold text-gray-700 uppercase">Tempel Teks Soal</label>
                <textarea name="plain_text" rows="8" placeholder="1. Hasil dari 2 + 3 adalah...&#10;A. 4&#10;B. 5&#10;C. 6&#10;D. 7&#10;Kunci: B"
                    class="w-full px-3 py-2 border border-gray-300 rounded-xl text-sm font-mono"></textarea>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700 bg-amber-50 border border-amber-200 p-3 rounded-xl cursor-pointer">
                <input type="checkbox" name="replace_existing" value="1" class="rounded text-amber-600">
                <span>Hapus &amp; gantikan soal yang sudah ada di jadwal ujian ini</span>
            </label>

            <div class="flex justify-end gap-2 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeImportModal()"
                    class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow cursor-pointer">
                    <i class="fas fa-file-import mr-1"></i> Proses Import
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
<script>
    const qStoreUrl = @json(route($routePrefix.'.questions.store', $exam));
    const qUpdateTemplateUrl = @json(route($routePrefix.'.questions.update', ['exam' => $exam->id, 'question' => '__QID__']));

    function switchQuestionTypeFields() {
        const type = document.getElementById('q_type').value;
        const pgPanel = document.getElementById('panel_pg_pgk');
        const bsPanel = document.getElementById('panel_bs');
        const matchPanel = document.getElementById('panel_match');
        const uraianPanel = document.getElementById('panel_uraian');

        pgPanel.classList.add('hidden');
        bsPanel.classList.add('hidden');
        matchPanel.classList.add('hidden');
        uraianPanel.classList.add('hidden');

        if (type === 'PG' || type === 'PGK') {
            pgPanel.classList.remove('hidden');
            document.querySelectorAll('.pg-single-key').forEach(el => {
                el.classList.toggle('hidden', type !== 'PG');
                el.classList.toggle('flex', type === 'PG');
            });
            document.querySelectorAll('.pg-multi-key').forEach(el => {
                el.classList.toggle('hidden', type !== 'PGK');
                el.classList.toggle('flex', type === 'PGK');
            });
        } else if (type === 'BS') {
            bsPanel.classList.remove('hidden');
        } else if (type === 'MENJODOHKAN') {
            matchPanel.classList.remove('hidden');
        } else {
            uraianPanel.classList.remove('hidden');
        }
    }

    function openQuestionModal() {
        document.getElementById('questionModalTitle').innerText = 'Tambah Soal CBT';
        document.getElementById('questionForm').action = qStoreUrl;
        document.getElementById('questionFormMethod').value = 'POST';
        document.getElementById('q_type').value = 'PG';
        document.getElementById('q_weight').value = 1;
        document.getElementById('q_text').value = '';
        ['A', 'B', 'C', 'D', 'E'].forEach(c => {
            document.getElementById('opt_pg_' + c).value = '';
            document.getElementById('key_pgk_' + c).checked = false;
        });
        document.getElementById('key_pg_A').checked = true;
        switchQuestionTypeFields();

        const modal = document.getElementById('questionModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function openEditQuestionModal(q) {
        document.getElementById('questionModalTitle').innerText = 'Edit Soal #' + q.question_number;
        document.getElementById('questionForm').action = qUpdateTemplateUrl.replace('__QID__', q.id);
        document.getElementById('questionFormMethod').value = 'PUT';
        document.getElementById('q_number').value = q.question_number;
        document.getElementById('q_type').value = q.question_type;
        document.getElementById('q_weight').value = q.weight;
        document.getElementById('q_text').value = q.question_text || '';

        ['A', 'B', 'C', 'D', 'E'].forEach(c => {
            document.getElementById('opt_pg_' + c).value = '';
            document.getElementById('key_pgk_' + c).checked = false;
        });

        if (q.question_type === 'PG' || q.question_type === 'PGK') {
            (q.options || []).forEach(opt => {
                const input = document.getElementById('opt_pg_' + opt.code);
                if (input) input.value = opt.text || '';
            });
            if (q.question_type === 'PG') {
                const radio = document.getElementById('key_pg_' + (q.answer_key || 'A'));
                if (radio) radio.checked = true;
            } else if (Array.isArray(q.answer_key)) {
                q.answer_key.forEach(code => {
                    const cb = document.getElementById('key_pgk_' + code);
                    if (cb) cb.checked = true;
                });
            }
        } else if (q.question_type === 'BS') {
            const items = (q.options && q.options.items) ? q.options.items : [];
            for (let i = 0; i < 4; i++) {
                document.getElementById('bs_stmt_' + i).value = items[i]?.statement || '';
                const key = (q.answer_key && items[i]) ? (q.answer_key[items[i].id] || 'B') : 'B';
                document.getElementById('bs_key_' + i).value = key;
            }
        } else if (q.question_type === 'MENJODOHKAN') {
            const premises = q.options?.premises || [];
            const responses = q.options?.responses || [];
            for (let i = 0; i < 4; i++) {
                document.getElementById('match_prem_' + i).value = premises[i]?.text || '';
                const respId = premises[i] && q.answer_key ? q.answer_key[premises[i].id] : null;
                const respObj = responses.find(r => r.id === respId);
                document.getElementById('match_resp_' + i).value = respObj?.text || '';
            }
        } else {
            document.getElementById('q_key_uraian').value = typeof q.answer_key === 'string' ? q.answer_key : '';
        }

        switchQuestionTypeFields();
        const modal = document.getElementById('questionModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeQuestionModal() {
        const modal = document.getElementById('questionModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openImportModal() {
        const modal = document.getElementById('importModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeImportModal() {
        const modal = document.getElementById('importModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function toggleImportMode(mode) {
        document.getElementById('import_file_panel').classList.toggle('hidden', mode !== 'file');
        document.getElementById('import_text_panel').classList.toggle('hidden', mode !== 'text');
    }
</script>
@endpush
