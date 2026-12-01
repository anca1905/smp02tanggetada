@extends('layouts.app')

@section('title', 'WhatsApp Gateway')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl p-6 text-white shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4" style="background: linear-gradient(135deg, #065f46 0%, #059669 100%); background-color: #065f46;">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-emerald-100 text-xs font-medium mb-2">
                <i class="fab fa-whatsapp"></i> Komunikasi &amp; Notifikasi Sekolah
            </div>
            <h1 class="text-2xl font-bold">WhatsApp Gateway</h1>
            <p class="text-emerald-100 text-sm mt-1">Integrasi notifikasi kehadiran siswa, informasi tagihan, dan pengumuman resmi ke orang tua/wali.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('tu.rekap') }}" class="px-4 py-2.5 bg-white/15 hover:bg-white/25 text-white rounded-xl font-medium text-sm transition flex items-center gap-2">
                <i class="fas fa-clipboard-list"></i> Rekap Absensi
            </a>
            <a href="{{ route('tu.settings.website') }}" class="px-4 py-2.5 bg-white text-emerald-900 hover:bg-emerald-50 rounded-xl font-semibold text-sm shadow transition flex items-center gap-2">
                <i class="fas fa-sliders-h"></i> Pengaturan Web
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3">
                <i class="fas fa-bell text-lg"></i>
            </div>
            <h2 class="font-bold text-gray-800 text-base">Notifikasi Presensi</h2>
            <p class="text-sm text-gray-600 mt-1">Pemberitahuan kehadiran atau ketidakhadiran siswa kepada nomor WhatsApp orang tua/wali.</p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-3">
                <i class="fas fa-bullhorn text-lg"></i>
            </div>
            <h2 class="font-bold text-gray-800 text-base">Broadcast Pengumuman</h2>
            <p class="text-sm text-gray-600 mt-1">Penyampaian informasi agenda sekolah, PPDB, dan jadwal kelulusan secara cepat.</p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-3">
                <i class="fas fa-comments text-lg"></i>
            </div>
            <h2 class="font-bold text-gray-800 text-base">Tautan Kontak Langsung</h2>
            <p class="text-sm text-gray-600 mt-1">Akses kirim pesan WhatsApp langsung tersedia di Rekap Absensi, BK, Perpustakaan, dan Buku Tamu.</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <div class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i class="fas fa-check-circle text-xl"></i>
            </div>
            <div>
                <h3 class="font-bold text-gray-800 text-base">Tersedia Penuh Tanpa Biaya Tambahan</h3>
                <p class="text-sm text-gray-600 mt-1 leading-relaxed">
                    Seluruh fitur WhatsApp Gateway termasuk dalam kontrak layanan SIMS Terpadu tanpa penguncian modul.
                    Jika sekolah menghubungkan nomor perangkat WhatsApp Gateway otomatis, konfigurasi API dapat dihubungkan kapan saja melalui tim teknis.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
