# Blueprint: Financial SaaS Multi-Tenant
**Stack: Laravel 11 + Livewire Volt + MySQL**

---

## 1. Overview Project

Web app SaaS multi-tenant untuk manajemen keuangan, mencakup 4 pilar utama:
- **Financial Plan** — perencanaan & budgeting
- **Statistik Laporan** — dashboard & export laporan
- **Sehat Finansial** — scoring kesehatan keuangan
- **Financial Stability** — tren stabilitas jangka panjang

Target: multi klien (tenant), masing-masing tenant punya data terisolasi, user, role, dan konfigurasi kategori sendiri.

---

## 2. Tech Stack

| Layer | Tools |
|---|---|
| Framework | Laravel 11 |
| UI Reaktif | Livewire 3 + **Volt** (single-file functional components) |
| Styling | Tailwind CSS + Alpine.js (bundled dengan Livewire) |
| Database | MySQL 8 |
| Multi-tenancy | `stancl/tenancy` (database-per-tenant) |
| Auth & Role | Laravel Fortify/Breeze (Volt starter kit) + `spatie/laravel-permission` |
| Queue/Job | Redis + Laravel Horizon |
| Chart | Livewire Charts (`asantibanez/livewire-charts`) atau Chart.js via Alpine |
| Export | `maatwebsite/excel`, `barryvdh/laravel-dompdf` |
| Testing | Pest PHP |
| Deployment | Docker + Dokploy (sesuai environment yang biasa kamu pakai) |

**Kenapa Volt, bukan Filament?**
Volt cocok kalau kamu mau bangun UI custom yang lebih sesuai branding tiap fitur finansial (misal wizard onboarding budget, kalkulator skor interaktif), dibanding admin-panel generik ala Filament. Trade-off: development sedikit lebih lama karena UI dibangun manual, tapi lebih fleksibel untuk UX konsumen (bukan cuma internal admin).

---

## 3. Arsitektur Multi-Tenancy

```
Central DB (landlord)
├── tenants
├── domains
├── subscriptions / plans
└── central_users (superadmin internal)

Tenant DB (per klien, terpisah database)
├── users
├── roles / permissions (Spatie, per-tenant)
├── categories
├── transactions
├── budgets
├── financial_health_scores
├── reports
└── audit_logs
```

- Identifikasi tenant via subdomain (`kliena.appkamu.com`) atau custom domain.
- Setiap tenant punya database sendiri → isolasi data kuat, gampang backup/restore per klien, cocok untuk data finansial sensitif.

---

## 4. Skema Database (Tenant DB)

### `users`
| Kolom | Tipe |
|---|---|
| id | bigint PK |
| name | varchar |
| email | varchar unique |
| password | varchar |
| role_id | FK → roles (via Spatie) |
| created_at / updated_at | timestamp |

### `categories`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| name | varchar | mis. "Operasional", "Gaji", "Investasi" |
| type | enum('income','expense') | |
| parent_id | bigint nullable | untuk sub-kategori |

### `transactions`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| category_id | FK | |
| user_id | FK | pencatat |
| amount | decimal(15,2) | |
| type | enum('income','expense') | |
| transaction_date | date | |
| description | text nullable | |
| attachment_path | varchar nullable | bukti transaksi |
| created_at / updated_at | timestamp | |

### `budgets`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| category_id | FK | |
| period_month | tinyint | |
| period_year | smallint | |
| planned_amount | decimal(15,2) | |
| status | enum('draft','approved','active','closed') | |

### `financial_health_scores`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| period_month | tinyint | |
| period_year | smallint | |
| cash_flow_ratio | decimal(5,2) | |
| savings_rate | decimal(5,2) | |
| debt_to_income_ratio | decimal(5,2) | |
| total_score | decimal(5,2) GENERATED ALWAYS AS (...) STORED | skor gabungan, dihitung otomatis |
| status_label | varchar | "Sehat" / "Waspada" / "Kritis" berdasarkan `total_score` |

### `reports`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| type | enum('monthly','quarterly','annual') | |
| period_start / period_end | date | |
| file_path | varchar | hasil export PDF/Excel |
| generated_by | FK users | |

---

## 5. Struktur Folder (Livewire Volt)

```
app/
├── Models/
│   ├── Transaction.php
│   ├── Budget.php
│   ├── Category.php
│   └── FinancialHealthScore.php
├── Services/
│   ├── FinancialHealthScoreService.php   // hitung skor
│   ├── ReportGeneratorService.php        // generate PDF/Excel
│   └── CashflowAnalyzerService.php
├── Jobs/
│   ├── CalculateMonthlyHealthScore.php
│   └── GenerateMonthlyReport.php
└── Livewire/ (opsional, jika butuh class-based di luar Volt)

resources/views/livewire/
├── dashboard/
│   ├── overview.blade.php          // Volt: ringkasan cashflow, skor, alert
│   └── health-score-widget.blade.php
├── transactions/
│   ├── index.blade.php             // list + filter
│   ├── create.blade.php            // form input
│   └── import.blade.php            // bulk import CSV
├── budgets/
│   ├── planner.blade.php           // wizard buat budget baru
│   └── comparison.blade.php        // rencana vs realisasi
├── reports/
│   ├── generator.blade.php
│   └── history.blade.php
└── settings/
    ├── categories.blade.php
    └── team-members.blade.php
```

Volt component contoh (`resources/views/livewire/dashboard/overview.blade.php`):
```php
use function Livewire\Volt\{state, computed};
use App\Models\Transaction;

state(['month' => now()->month, 'year' => now()->year]);

$totalIncome = computed(fn () => Transaction::income()->period($this->month, $this->year)->sum('amount'));
$totalExpense = computed(fn () => Transaction::expense()->period($this->month, $this->year)->sum('amount'));
```

---

## 6. Modul & Fitur Utama

**A. Financial Plan**
- Wizard pembuatan budget per kategori/bulan
- Approval flow (draft → approved) pakai `spatie/laravel-model-states`
- Perbandingan rencana vs realisasi (progress bar per kategori)

**B. Statistik Laporan**
- Dashboard ringkasan (cashflow chart, top expense category, tren bulanan)
- Export ke PDF/Excel terjadwal (queue job, supaya tidak block request)
- Filter periode custom (harian/bulanan/tahunan)

**C. Sehat Finansial (Scoring)**
- `FinancialHealthScoreService` menghitung rasio standar:
  - Cash flow ratio = income / expense
  - Savings rate = (income - expense) / income
  - Debt to income ratio (jika ada modul utang)
- Job terjadwal (`CalculateMonthlyHealthScore`) jalan tiap akhir bulan via Laravel Scheduler
- Histori skor disimpan untuk grafik tren

**D. Financial Stability**
- Grafik tren skor kesehatan 6–12 bulan terakhir
- Notifikasi otomatis jika skor turun signifikan (Laravel Notification + email/WhatsApp, bisa reuse pengalaman kamu dari project chatbot WA)

---

## 7. Role & Permission (Spatie)

| Role | Akses |
|---|---|
| `owner` | full akses, kelola tim & billing |
| `finance_staff` | input transaksi, kelola budget |
| `viewer` | lihat dashboard & laporan saja |
| `auditor` | akses read-only + export laporan |

---

## 8. Roadmap Pengerjaan (6 Minggu)

| Minggu | Fokus |
|---|---|
| 1 | Setup Laravel + Volt + stancl/tenancy, struktur DB central & tenant, auth |
| 2 | Modul transaksi & kategori (CRUD, import CSV) |
| 3 | Modul budgeting (planner, approval flow, comparison) |
| 4 | Dashboard statistik + chart + export laporan |
| 5 | Modul scoring sehat finansial + job scheduler + notifikasi |
| 6 | Testing (Pest), polish UI, deployment (Docker/Dokploy) |

---

## 9. Package Utama (`composer.json`)

```
laravel/framework: ^11.0
livewire/livewire: ^3.0
livewire/volt: ^1.0
stancl/tenancy: ^3.8
spatie/laravel-permission: ^6.0
spatie/laravel-model-states: ^2.0
maatwebsite/excel: ^3.1
barryvdh/laravel-dompdf: ^2.0
laravel/horizon: ^5.0
asantibanez/livewire-charts: ^3.0
```

---

## Catatan
Blueprint ini reusable dari pola yang sudah kamu jalankan di sistem sekolah (multi-tenancy, Spatie Permission, GENERATED COLUMN untuk skor) — hanya domain modelnya yang berubah dari akademik ke finansial.
