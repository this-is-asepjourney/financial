<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FinancialSaaS — Platform Keuangan Multi-Tenant</title>
    <meta name="description" content="Platform manajemen keuangan SaaS multi-tenant berbasis Laravel">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --violet: #7c3aed;
            --indigo: #4f46e5;
            --slate-900: #0f172a;
            --slate-800: #1e293b;
            --slate-600: #475569;
            --slate-400: #94a3b8;
            --slate-100: #f1f5f9;
            --emerald: #10b981;
            --amber: #f59e0b;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--slate-900);
            color: #fff;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Background gradient */
        .bg-gradient {
            position: fixed;
            inset: 0;
            background: radial-gradient(ellipse 80% 60% at 50% -10%, rgba(124,58,237,0.3) 0%, transparent 60%),
                        radial-gradient(ellipse 60% 40% at 80% 80%, rgba(79,70,229,0.15) 0%, transparent 50%),
                        var(--slate-900);
            z-index: 0;
        }

        .content { position: relative; z-index: 1; }

        /* Navbar */
        nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.25rem 2rem;
            border-bottom: 1px solid rgba(255,255,255,0.07);
            backdrop-filter: blur(12px);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .nav-logo { display: flex; align-items: center; gap: 0.75rem; }
        .nav-logo-icon {
            width: 36px; height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, #7c3aed, #4f46e5);
            display: flex; align-items: center; justify-content: center;
        }
        .nav-logo-icon svg { width: 18px; height: 18px; color: white; }
        .nav-logo-text { font-weight: 700; font-size: 1rem; color: white; }
        .nav-logo-sub { font-size: 0.7rem; color: rgba(167,139,250,0.8); }

        /* Hero */
        .hero {
            max-width: 900px;
            margin: 0 auto;
            padding: 5rem 2rem 3rem;
            text-align: center;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(124,58,237,0.15);
            border: 1px solid rgba(124,58,237,0.3);
            color: rgba(167,139,250,1);
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.35rem 1rem;
            border-radius: 999px;
            margin-bottom: 1.5rem;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        h1 {
            font-size: clamp(2.5rem, 6vw, 4.5rem);
            font-weight: 900;
            line-height: 1.1;
            background: linear-gradient(135deg, #fff 0%, rgba(255,255,255,0.7) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1.25rem;
        }
        h1 span {
            background: linear-gradient(135deg, #a78bfa 0%, #818cf8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .hero-sub {
            font-size: 1.15rem;
            color: var(--slate-400);
            max-width: 580px;
            margin: 0 auto 2.5rem;
            line-height: 1.7;
        }

        /* Tenant form */
        .tenant-box {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 20px;
            padding: 2rem;
            max-width: 480px;
            margin: 0 auto 4rem;
            backdrop-filter: blur(10px);
        }
        .tenant-box h3 {
            font-size: 1rem;
            font-weight: 600;
            color: white;
            margin-bottom: 0.5rem;
        }
        .tenant-box p {
            font-size: 0.825rem;
            color: var(--slate-400);
            margin-bottom: 1.25rem;
        }
        .tenant-input-row {
            display: flex;
            gap: 0.5rem;
        }
        .tenant-input {
            flex: 1;
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 10px;
            padding: 0.7rem 1rem;
            color: white;
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            outline: none;
            transition: border-color 0.2s;
        }
        .tenant-input:focus { border-color: rgba(124,58,237,0.6); }
        .tenant-input::placeholder { color: var(--slate-600); }
        .tenant-suffix {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 10px;
            padding: 0.7rem 0.75rem;
            color: var(--slate-400);
            font-size: 0.85rem;
            white-space: nowrap;
            display: flex;
            align-items: center;
        }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, var(--violet), var(--indigo));
            color: white;
            border: none;
            border-radius: 10px;
            padding: 0.7rem 1.25rem;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            white-space: nowrap;
        }
        .btn-primary:hover { opacity: 0.9; transform: translateY(-1px); box-shadow: 0 10px 30px rgba(124,58,237,0.4); }

        /* Features */
        .features {
            max-width: 1100px;
            margin: 0 auto 4rem;
            padding: 0 2rem;
        }
        .features-label {
            text-align: center;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--slate-400);
            margin-bottom: 2.5rem;
        }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.25rem;
        }
        .feature-card {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 16px;
            padding: 1.5rem;
            transition: all 0.3s;
        }
        .feature-card:hover {
            background: rgba(255,255,255,0.06);
            border-color: rgba(124,58,237,0.3);
            transform: translateY(-2px);
        }
        .feature-icon {
            width: 42px; height: 42px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 1rem;
        }
        .feature-card h4 {
            font-size: 0.95rem;
            font-weight: 600;
            color: white;
            margin-bottom: 0.4rem;
        }
        .feature-card p {
            font-size: 0.825rem;
            color: var(--slate-400);
            line-height: 1.6;
        }

        /* Stats */
        .stats {
            display: flex;
            justify-content: center;
            gap: 3rem;
            padding: 2.5rem 2rem;
            border-top: 1px solid rgba(255,255,255,0.06);
            border-bottom: 1px solid rgba(255,255,255,0.06);
            margin-bottom: 4rem;
        }
        .stat-item { text-align: center; }
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #a78bfa, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .stat-label { font-size: 0.8rem; color: var(--slate-400); margin-top: 0.25rem; }

        /* Dev info */
        .dev-info {
            max-width: 700px;
            margin: 0 auto 4rem;
            padding: 1.5rem 2rem;
            background: rgba(16,185,129,0.06);
            border: 1px solid rgba(16,185,129,0.2);
            border-radius: 16px;
        }
        .dev-info h4 { font-size: 0.9rem; font-weight: 600; color: var(--emerald); margin-bottom: 0.75rem; }
        .dev-info code {
            display: block;
            background: rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 8px;
            padding: 0.6rem 1rem;
            font-family: 'Courier New', monospace;
            font-size: 0.8rem;
            color: #86efac;
            margin: 0.35rem 0;
        }
        .dev-info p { font-size: 0.825rem; color: var(--slate-400); margin-bottom: 0.5rem; }

        footer {
            text-align: center;
            padding: 2rem;
            color: var(--slate-600);
            font-size: 0.8rem;
            border-top: 1px solid rgba(255,255,255,0.05);
        }

        @media (max-width: 600px) {
            .stats { gap: 1.5rem; flex-wrap: wrap; }
            .tenant-input-row { flex-direction: column; }
        }
    </style>
</head>
<body>
<div class="bg-gradient"></div>
<div class="content">
    <!-- Navbar -->
    <nav>
        <div class="nav-logo">
            <div class="nav-logo-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
            </div>
            <div>
                <div class="nav-logo-text">FinancialSaaS</div>
                <div class="nav-logo-sub">Central Platform</div>
            </div>
        </div>
        <span style="font-size:0.75rem; color: rgba(255,255,255,0.3);">Powered by Laravel {{ app()->version() }}</span>
    </nav>

    <!-- Hero -->
    <div class="hero">
        <div class="badge">
            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            Multi-Tenant Financial Platform
        </div>
        <h1>Kelola Keuangan Bisnis<br><span>Lebih Cerdas</span></h1>
        <p class="hero-sub">Platform SaaS manajemen keuangan lengkap — transaksi, budgeting, laporan, skor kesehatan finansial, dan manajemen tim dalam satu dasbor terpadu.</p>

        <!-- Tenant Access Form -->
        <div class="tenant-box">
            <h3>🚀 Akses Aplikasi Tenant</h3>
            <p>Masukkan ID tenant Anda untuk mengakses dasbor keuangan</p>
            <div class="tenant-input-row">
                <input type="text" class="tenant-input" id="tenantId" placeholder="contoh: foo2" value="">
                <span class="tenant-suffix">.localhost:8000</span>
                <button class="btn-primary" onclick="goToTenant()">Akses →</button>
            </div>
            <p style="font-size:0.75rem; color:rgba(255,255,255,0.25); margin-top:0.75rem; margin-bottom:0;">
                Pastikan domain tenant sudah ditambahkan di file hosts sistem Anda
            </p>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats">
        <div class="stat-item">
            <div class="stat-number">10+</div>
            <div class="stat-label">Halaman Fitur</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">4</div>
            <div class="stat-label">Level Akses</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">∞</div>
            <div class="stat-label">Tenant</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">100%</div>
            <div class="stat-label">Isolasi Data</div>
        </div>
    </div>

    <!-- Features -->
    <div class="features">
        <p class="features-label">Fitur Platform</p>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon" style="background:rgba(16,185,129,0.12);">💰</div>
                <h4>Manajemen Transaksi</h4>
                <p>Catat pemasukan & pengeluaran, filter, cari, edit, dan import massal via CSV. Klasifikasi otomatis berdasarkan kategori.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon" style="background:rgba(124,58,237,0.12);">📊</div>
                <h4>Financial Planning</h4>
                <p>Rencanakan budget per kategori bulanan dengan approval workflow (draft → approved → active) dan pantau realisasinya real-time.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon" style="background:rgba(245,158,11,0.12);">❤️</div>
                <h4>Skor Kesehatan Finansial</h4>
                <p>Analisis otomatis cash flow ratio, savings rate, dan DTI. Skor 0-100 dengan label Sehat / Waspada / Kritis.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon" style="background:rgba(59,130,246,0.12);">📈</div>
                <h4>Laporan & Analitik</h4>
                <p>Generate laporan bulanan, triwulanan, dan tahunan. Tren cashflow 6 bulan dan perbandingan antar periode.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon" style="background:rgba(236,72,153,0.12);">👥</div>
                <h4>Manajemen Tim</h4>
                <p>Undang anggota tim dengan role berbeda: Owner, Finance Staff, Auditor, dan Viewer. Kontrol akses granular.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon" style="background:rgba(20,184,166,0.12);">🏢</div>
                <h4>Multi-Tenant Terisolasi</h4>
                <p>Setiap tenant mendapat database terpisah. Data 100% terisolasi antar perusahaan. Auto-migrasi dan auto-seed saat tenant baru dibuat.</p>
            </div>
        </div>
    </div>

    <!-- Dev Info -->
    <div style="padding: 0 2rem;">
        <div class="dev-info">
            <h4>⚙️ Panduan Development — Cara Mengakses Tenant</h4>
            <p>1. Tambahkan baris berikut di file <strong>C:\Windows\System32\drivers\etc\hosts</strong>:</p>
            <code>127.0.0.1  foo2.localhost</code>
            <p>2. Akses tenant melalui browser:</p>
            <code>http://foo2.localhost:8000/login</code>
            <p>3. Login dengan kredensial:</p>
            <code>Email: admin@foo2.localhost  |  Password: vCYIUJE5qHSa</code>
            <p style="margin-top:0.5rem;">4. Untuk membuat tenant baru, jalankan:</p>
            <code>php artisan tenant:create-admin {tenant-id} "{Nama}" "{email}"</code>
        </div>
    </div>

    <footer>
        © {{ date('Y') }} FinancialSaaS — Built with Laravel {{ app()->version() }}, Livewire Volt &amp; Tailwind CSS
    </footer>
</div>

<script>
function goToTenant() {
    const tenantId = document.getElementById('tenantId').value.trim();
    if (!tenantId) {
        document.getElementById('tenantId').focus();
        return;
    }
    const port = location.port ? ':' + location.port : '';
    window.location.href = `http://${tenantId}.${location.hostname}${port}/login`;
}
document.getElementById('tenantId').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') goToTenant();
});
</script>
</body>
</html>
