<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeliharaan Sistem (Maintenance) - SMP Negeri 2 Tanggetada</title>
    @include('partials.favicon')
    <meta name="robots" content="noindex, nofollow, noarchive">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-body: #f8fafc;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
            --primary: #1d4ed8;
            --primary-dark: #1e3a8a;
            --primary-soft: #eff6ff;
            --primary-border: #bfdbfe;
            --accent: #0284c7;
            --warning-soft: #fffbeb;
            --warning-border: #fde68a;
            --warning-text: #92400e;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --text-body: #334155;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-body);
            background-image: radial-gradient(#e2e8f0 1.2px, transparent 1.2px);
            background-size: 24px 24px;
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
            line-height: 1.6;
            position: relative;
            overflow-x: hidden;
        }

        .ambient-glow {
            position: fixed;
            top: -120px;
            left: 50%;
            transform: translateX(-50%);
            width: 780px;
            height: 400px;
            background: radial-gradient(circle, rgba(37, 99, 235, 0.08) 0%, rgba(248, 250, 252, 0) 70%);
            pointer-events: none;
            z-index: 0;
        }

        .container {
            max-width: 740px;
            width: 100%;
            position: relative;
            z-index: 10;
        }

        /* Top Identity */
        .brand-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
            padding: 0 4px;
        }

        .school-identity {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .school-logo-box {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.04);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 4px;
        }

        .school-logo-box img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .school-info h2 {
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 0.3px;
            color: #0f172a;
        }

        .school-info p {
            font-size: 12px;
            color: var(--text-muted);
        }

        .system-badge {
            background: var(--primary-soft);
            border: 1px solid var(--primary-border);
            color: var(--primary);
            font-size: 11px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 999px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #f59e0b;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.25);
        }

        /* Main Maintenance Card */
        .notice-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.08);
            overflow: hidden;
            margin-bottom: 18px;
        }

        .maintenance-banner {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: #ffffff;
            padding: 26px 28px;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .banner-icon {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .banner-icon svg {
            width: 26px;
            height: 26px;
            fill: none;
            stroke: #ffffff;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .banner-title h1 {
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 0.2px;
            line-height: 1.3;
            margin-bottom: 4px;
            color: #ffffff;
        }

        .banner-title p {
            font-size: 13px;
            color: #dbeafe;
            font-weight: 500;
        }

        .card-body {
            padding: 26px 28px;
        }

        .formal-text {
            font-size: 14px;
            color: var(--text-body);
            margin-bottom: 20px;
            line-height: 1.65;
        }

        .formal-text strong {
            color: var(--text-main);
        }

        /* Status Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
        }

        .info-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 14px;
        }

        .info-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            font-weight: 700;
            margin-bottom: 3px;
        }

        .info-val {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--text-main);
        }

        .info-val.highlight {
            color: var(--primary);
        }

        .maintenance-note {
            background: var(--warning-soft);
            border: 1px solid var(--warning-border);
            border-left: 4px solid #f59e0b;
            padding: 12px 16px;
            border-radius: 0 10px 10px 0;
            font-size: 12.5px;
            color: var(--warning-text);
            line-height: 1.55;
        }

        /* Skillance Digital Indonesia Promo Card */
        .promo-card {
            background: #ffffff;
            border: 1px solid #bfdbfe;
            border-radius: 20px;
            box-shadow: 0 12px 30px -12px rgba(37, 99, 235, 0.14);
            padding: 24px 28px;
            position: relative;
            overflow: hidden;
        }

        .promo-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 14px;
        }

        .promo-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .promo-logo {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 100%);
            color: #ffffff;
            font-weight: 800;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(29, 78, 216, 0.25);
        }

        .promo-title-wrap h3 {
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
        }

        .promo-title-wrap p {
            font-size: 12px;
            color: #2563eb;
            font-weight: 600;
        }

        .promo-pill {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .promo-desc {
            font-size: 13.5px;
            color: #334155;
            margin-bottom: 16px;
            line-height: 1.6;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }

        @media (max-width: 580px) {
            .services-grid {
                grid-template-columns: 1fr;
            }
        }

        .service-chip {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 12px;
            display: flex;
            align-items: flex-start;
            gap: 9px;
            font-size: 12.5px;
            color: #1e293b;
        }

        .service-check {
            width: 18px;
            height: 18px;
            border-radius: 6px;
            background: #dbeafe;
            color: #1d4ed8;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
            font-size: 11px;
            font-weight: 800;
        }

        .promo-cta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding-top: 16px;
            border-top: 1px dashed #cbd5e1;
        }

        .promo-contact-info {
            font-size: 12.5px;
            color: #475569;
        }

        .promo-contact-info strong {
            color: #0f172a;
        }

        .btn-wa {
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            padding: 11px 20px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #16a34a;
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(22, 163, 74, 0.25);
            transition: all 0.2s ease;
        }

        .btn-wa:hover {
            background: #15803d;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(22, 163, 74, 0.35);
        }

        /* Footer */
        .footer-note {
            margin-top: 22px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .footer-note a {
            color: #64748b;
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer-note a:hover {
            color: #0f172a;
        }
    </style>
</head>
<body>
    <div class="ambient-glow"></div>

    <div class="container">
        <!-- Top School Identity -->
        <header class="brand-header">
            <div class="school-identity">
                <div class="school-logo-box">
                    @php
                        $schoolFavicon = !empty($site_settings['school_logo'])
                            ? asset('storage/' . $site_settings['school_logo'])
                            : 'https://upload.wikimedia.org/wikipedia/commons/9/9c/Logo_of_Ministry_of_Education_and_Culture_of_Republic_of_Indonesia.svg';
                    @endphp
                    <img src="{{ $schoolFavicon }}" alt="Logo SMP Negeri 2 Tanggetada">
                </div>
                <div class="school-info">
                    <h2>SMP NEGERI 2 TANGGETADA</h2>
                    <p>Sistem Informasi Manajemen Sekolah (SIMS)</p>
                </div>
            </div>
            <span class="system-badge">
                <span class="status-dot"></span>
                Pemeliharaan Sistem
            </span>
        </header>

        <!-- Main Maintenance Card -->
        <main class="notice-card">
            <div class="maintenance-banner">
                <div class="banner-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                    </svg>
                </div>
                <div class="banner-title">
                    <h1>SISTEM SEDANG DALAM PEMELIHARAAN</h1>
                    <p>Scheduled Server Maintenance &bull; Peningkatan Performa &amp; Keamanan Layanan</p>
                </div>
            </div>

            <div class="card-body">
                <p class="formal-text">
                    Mohon maaf atas ketidaknyamanannya. Saat ini portal web dan layanan <strong>Sistem Informasi Manajemen Sekolah (SIMS) SMP Negeri 2 Tanggetada</strong> sedang menjalani proses <strong>pemeliharaan sistem dan optimalisasi server berkala</strong> guna menjaga kecepatan, stabilitas, serta keamanan data akademik.
                </p>

                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Status Layanan</div>
                        <div class="info-val highlight">Maintenance Berkala</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Cakupan Sistem</div>
                        <div class="info-val">Portal Web, LMS &amp; Aplikasi</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Keamanan Data</div>
                        <div class="info-val">Aman &amp; Terenkripsi</div>
                    </div>
                </div>

                <div class="maintenance-note">
                    <strong>Informasi Akses:</strong> Seluruh data siswa, guru, absensi, dan arsip sekolah tetap aman dan tersimpan dengan baik. Layanan akan kembali dapat diakses secara normal setelah proses pemeliharaan dan sinkronisasi pengelola selesai dilakukan.
                </div>
            </div>
        </main>

        <!-- Skillance Digital Indonesia Advertisement / Promo Card -->
        <section class="promo-card" aria-label="Layanan Skillance Digital Indonesia">
            <div class="promo-header">
                <div class="promo-brand">
                    <div class="promo-logo">S</div>
                    <div class="promo-title-wrap">
                        <h3>Skillance Digital Indonesia</h3>
                        <p>Software House, Website Sekolah &amp; Konsultan IT Pendidikan</p>
                    </div>
                </div>
                <span class="promo-pill">Partner Digitalisasi Sekolah</span>
            </div>

            <p class="promo-desc">
                Butuh website resmi sekolah, sistem presensi QR/RFID, aplikasi Android/iOS, atau sistem informasi manajemen terintegrasi untuk instansi Anda? Percayakan transformasi digital sekolah &amp; bisnis Anda bersama <strong>Skillance Digital Indonesia</strong>.
            </p>

            <div class="services-grid">
                <div class="service-chip">
                    <span class="service-check">✓</span>
                    <div><strong>Website Sekolah &amp; PPDB Online</strong><br><span style="color:#64748b; font-size:11.5px;">Domain resmi .sch.id &amp; desain modern</span></div>
                </div>
                <div class="service-chip">
                    <span class="service-check">✓</span>
                    <div><strong>SIMS &amp; Presensi QR / RFID</strong><br><span style="color:#64748b; font-size:11.5px;">Notifikasi WhatsApp &amp; pantauan real-time</span></div>
                </div>
                <div class="service-chip">
                    <span class="service-check">✓</span>
                    <div><strong>Aplikasi Mobile Android &amp; iOS</strong><br><span style="color:#64748b; font-size:11.5px;">Portal siswa, guru, dan wali murid</span></div>
                </div>
                <div class="service-chip">
                    <span class="service-check">✓</span>
                    <div><strong>Custom Software &amp; Maintenance</strong><br><span style="color:#64748b; font-size:11.5px;">Cloud server stabil &amp; pendampingan penuh</span></div>
                </div>
            </div>

            <div class="promo-cta">
                <div class="promo-contact-info">
                    Konsultasi &amp; Pemesanan Layanan:<br>
                    <strong>WhatsApp: {{ $whatsappDisplay }}</strong> &bull; Web: <strong>skillance.cloud</strong>
                </div>
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="btn-wa">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.711 2.598 2.664-.698c.993.587 1.956.887 2.801.887 3.177 0 5.766-2.588 5.766-5.768 0-3.18-2.587-5.772-5.771-5.772zm3.392 8.243c-.145.409-.844.757-1.18.796-.341.04-.77.065-2.228-.537-1.742-.722-2.855-2.482-2.942-2.597-.087-.116-.708-.941-.708-1.793 0-.852.447-1.272.607-1.446.16-.175.348-.219.465-.219.116 0 .233.001.335.006.107.005.25.04.39.378.145.349.494 1.206.538 1.293.044.088.073.19.015.305-.058.117-.088.19-.175.292-.087.102-.184.227-.263.306-.087.087-.179.182-.077.357.102.175.453.747.971 1.208.667.594 1.23.778 1.405.865.175.088.277.073.379-.044.102-.117.437-.51.554-.685.117-.175.233-.146.393-.087.16.058 1.018.48 1.193.568.175.087.292.131.335.204.043.073.043.423-.102.832z"/>
                    </svg>
                    Hubungi Skillance ({{ $whatsappDisplay }})
                </a>
            </div>
        </section>

        <!-- Footer Note -->
        <footer class="footer-note">
            <span>&copy; {{ date('Y') }} Skillance Digital Indonesia &bull; Solusi Digital Pendidikan</span>
            <span>&bull;</span>
            <a href="{{ route('dev.portal.login') }}">Pengembang</a>
        </footer>
    </div>
</body>
</html>
