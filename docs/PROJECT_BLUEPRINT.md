# ECOCYCLE — PROJECT BLUEPRINT

Versi: 1.3 — 25 Desember 2026
Status: Tahap 1–6 selesai dan diuji runtime, termasuk revisi Tahap 4 (Smart Waste Management & Digital Waste Bank). Tahap 7 (rilis/deploy) belum dilakukan. Lihat bagian 13–14.

**Ringkasan angka acuan:** 19 tabel (Tahap 1 = 6, Tahap 2 = 1 `waste_categories`, Tahap 3 = 7, Tahap 4 = 5 `waste_banks`, `waste_bank_categories`, `waste_submissions`, `waste_submission_items`, `eco_point_transactions`) dan 65 route rencana. **Realisasi: 80 route aktif** (65 route rencana + 15 route tambahan Tahap 2–6, termasuk 8 route bank sampah admin, daftar/detail bank sampah, complete pengajuan, detail pengguna, dan hapus kategori terproteksi). Daftar file uji: 14 file uji (6 unit, 8 integrasi) ditambah `tests/run.php` dan `tests/TestCase.php` — semua sudah dibuat. Perubahan v1.2 dicatat di bagian 12; hasil pelaksanaan Tahap 2–6 dicatat di bagian 13; revisi Tahap 4 dicatat di bagian 14.

## 1. Kondisi workspace

Hasil pemeriksaan `E:\traspace` pada 23 Desember 2026:

- Workspace **tidak memiliki kode proyek**. Tidak ada file PHP, HTML, SQL, atau konfigurasi.
- Satu-satunya folder yang ada adalah `.freebuff/` (berkas internal tool, bukan bagian aplikasi).
- Folder ini bukan repositori git (belum ada `.git`).
- Tidak ada file yang dihapus atau diganti.

Tahap ini hanya **menambah** tiga dokumen: `GEMINI.md`, `docs/PROJECT_BLUEPRINT.md`, `docs/IMPLEMENTATION_PLAN.md`.

## 2. Prinsip arsitektur

1. **Modular PHP Native** tanpa framework besar. Alur request: front controller → router → middleware → controller → service → model → view/JSON.
2. **Satu arah ketergantungan**: Controller memanggil Service; Service memanggil Model; Model memakai `Database` (PDO). View tidak memanggil Model.
3. **Keamanan berlapis**: session aman, CSRF, autentikasi, otorisasi role, cek kepemilikan, validasi server, prepared statement, escape output.
4. **Satu sumber kebenaran untuk poin**: buku besar `eco_point_transactions`; saldo pengguna (`users.eco_points_balance`) diperbarui dalam transaksi yang sama.
5. **Data nyata**: semua statistik dihitung dari database. Data demo ditandai `is_demo = 1` dan dikecualikan dari statistik secara default.

### 2.1 Lapisan aplikasi

| Lapisan | Lokasi | Tanggung jawab |
|---|---|---|
| Front Controller | `public/index.php` | Memuat bootstrap, memanggil router, menangani error |
| Bootstrap | `bootstrap.php` | Autoloader, `.env`, config, timezone, session, error handler |
| Core | `app/Core/` | `Router`, `Request`, `Response`, `View`, `Database`, `Session`, `Auth`, `Env` |
| Config | `config/` | `app.php`, `database.php`, `security.php` |
| Routes | `routes/web.php` | Tabel route: method, path, handler, middleware |
| Middleware | `app/Middleware/` | `StartSession` (di bootstrap), `CsrfMiddleware`, `AuthMiddleware`, `GuestMiddleware`, `RoleMiddleware` |
| Controllers | `app/Controllers/` | Menerima request, memanggil service, memilih view/redirect |
| Services | `app/Services/` | Logika bisnis dan transaksi database |
| Models | `app/Models/` | Query prepared statement ke satu tabel |
| Helpers | `app/Helpers/` | `functions.php` (`e`, `csrf_field`, `old`, `flash`, `redirect`, `asset`), `Validator`, `Csrf`, `Upload`, `HtmlSanitizer` |
| Views | `app/Views/` | Template PHP murni + Bootstrap 5 lokal |

### 2.2 Alur request

```
Browser → public/index.php
  → bootstrap.php (autoload, env, config, session aman, error handler)
  → Router::dispatch(Request)
      → cocokkan method + path (fallback ?r=/path)
      → middleware: Guest / Auth / Role / CSRF
      → Controller@method
          → Service (validasi bisnis, transaksi)
              → Model (PDO prepared statement)
          → View (HTML) atau Response::redirect()
  → error 403/404/500 ditangani View errors
```

### 2.3 Routing

- Format route: `['GET', '/admin/users/{id}/edit', [Admin\UserController::class, 'edit'], ['auth', 'role:admin']]`.
- Parameter `{id}` hanya cocok dengan angka (`[0-9]+`), `{slug}` dengan `[a-z0-9-]+`.
- Apache: `public/.htaccess` menulis ulang semua request ke `index.php`. Path dihitung relatif terhadap base path aplikasi.
- Fallback tanpa rewrite: `public/index.php?r=/admin/users`.
- Request non-cocok → 404. Method salah pada path yang ada → 405.

### 2.4 Konfigurasi dan rahasia

- `.env` (tidak masuk git) berisi: `APP_ENV`, `APP_URL`, `APP_DEBUG`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` (hanya untuk seed awal), `SESSION_IDLE_MINUTES`.
- `.env.example` berisi nama kunci yang sama tanpa nilai rahasia.
- `APP_DEBUG=false` di produksi: error ditampilkan sebagai halaman 500 generik, detail masuk `storage/logs/app.log`.
- Bootstrap lokal: Bootstrap 5 CSS/JS disimpan di `public/assets/vendor/` agar kompetisi tidak bergantung internet.

## 3. Struktur folder target

```
ecocycle/
├── public/
│   ├── index.php                  # front controller
│   ├── .htaccess                  # rewrite + security headers
│   ├── uploads/
│   │   ├── .htaccess              # tolak eksekusi PHP di folder ini
│   │   ├── modules/               # cover materi (opsional)
│   │   └── deposits/              # bukti setoran sampah
│   └── assets/
│       ├── css/app.css
│       ├── js/app.js
│       ├── js/quiz-admin.js       # form soal dinamis
│       └── vendor/bootstrap/      # bootstrap.min.css, bootstrap.bundle.min.js
├── app/
│   ├── Core/
│   │   ├── Router.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── View.php
│   │   ├── Database.php
│   │   ├── Session.php
│   │   ├── Auth.php
│   │   ├── Env.php
│   │   ├── Config.php
│   │   └── HttpException.php
│   ├── Controllers/
│   │   ├── HomeController.php
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── ProfileController.php
│   │   ├── MaterialController.php
│   │   ├── QuizController.php
│   │   ├── AttemptController.php
│   │   ├── ProgressController.php
│   │   ├── DepositController.php
│   │   ├── WalletController.php
│   │   ├── Admin/
│   │   │   ├── DashboardController.php
│   │   │   ├── UserController.php
│   │   │   ├── WasteCategoryController.php
│   │   │   ├── ModuleController.php
│   │   │   ├── QuizController.php
│   │   │   ├── DepositController.php
│   │   │   ├── AnalyticsController.php
│   │   │   └── AuditLogController.php
│   │   └── Guru/
│   │       ├── DashboardController.php
│   │       ├── SchoolController.php   # Tahap 1: data sekolah (baca saja)
│   │       └── StudentController.php  # Tahap 5
│   ├── Models/
│   │   ├── Role.php               # Tahap 1
│   │   ├── User.php               # Tahap 1
│   │   ├── School.php             # Tahap 1
│   │   ├── SchoolClass.php        # Tahap 1 (tabel classes)
│   │   ├── LoginAttempt.php       # Tahap 1
│   │   ├── AuditLog.php           # Tahap 1
│   │   ├── LearningModule.php
│   │   ├── Quiz.php
│   │   ├── Question.php
│   │   ├── Option.php
│   │   ├── QuizAttempt.php
│   │   ├── QuizAttemptAnswer.php
│   │   ├── LearningProgress.php
│   │   ├── WasteCategory.php
│   │   ├── WasteDeposit.php
│   │   └── EcoPointTransaction.php
│   ├── Middleware/
│   │   ├── Middleware.php         # interface
│   │   ├── CsrfMiddleware.php
│   │   ├── AuthMiddleware.php
│   │   ├── GuestMiddleware.php
│   │   ├── RoleMiddleware.php
│   │   └── SchoolMiddleware.php   # Tahap 1: batas data sekolah untuk guru
│   ├── Services/
│   │   ├── AuthService.php
│   │   ├── ProgressService.php
│   │   ├── QuizService.php
│   │   ├── DepositService.php
│   │   ├── PointService.php
│   │   ├── AnalyticsService.php
│   │   └── AuditService.php
│   ├── Helpers/
│   │   ├── functions.php          # Tahap 1
│   │   ├── Validator.php          # Tahap 1
│   │   ├── Csrf.php               # Tahap 1
│   │   ├── HtmlSanitizer.php      # Tahap 3
│   │   └── Upload.php             # Tahap 4
│   └── Views/
│       ├── layouts/app.php        # layout setelah login (sidebar per role)
│       ├── layouts/guest.php      # layout halaman publik/auth
│       ├── partials/sidebar.php, flash.php, pagination.php (Tahap 2)
│       ├── home/index.php
│       ├── auth/login.php, register.php
│       ├── errors/403.php, 404.php, 405.php, 500.php
│       ├── profile/edit.php
│       ├── learner/
│       │   ├── dashboard.php
│       │   ├── materials/index.php, show.php
│       │   ├── quizzes/show.php
│       │   ├── attempts/take.php, result.php
│       │   ├── progress/index.php
│       │   ├── deposits/index.php, create.php, show.php
│       │   └── wallet/index.php
│       ├── admin/
│       │   ├── dashboard.php
│       │   ├── users/index.php, form.php
│       │   ├── waste-categories/index.php, form.php
│       │   ├── modules/index.php, form.php
│       │   ├── quizzes/index.php, form.php, questions.php
│       │   ├── deposits/index.php, show.php
│       │   ├── analytics/index.php
│       │   └── audit/index.php
│       └── guru/
│           ├── dashboard.php
│           ├── school.php                 # Tahap 1
│           └── students/index.php, show.php   # Tahap 5
├── config/
│   ├── app.php
│   ├── database.php
│   └── security.php
├── routes/web.php
├── database/
│   ├── schema.sql                 # skema 16 tabel (aman dijalankan ulang, tanpa DROP)
│   ├── seed.sql                   # role dasar (tanpa data demo)
│   └── seed_demo.sql              # opsional: sekolah/kelas/akun demo (is_demo = 1) + konten demo Tahap 6; hanya dengan flag --demo
├── scripts/
│   └── install.php                # buat DB, jalankan schema + seed, buat admin dari .env
├── storage/logs/.gitkeep
├── tests/
│   ├── run.php                    # runner uji CLI (unit selalu; integrasi jika DB tersedia)
│   ├── TestCase.php               # helper assertion sederhana
│   ├── Unit/
│   │   ├── ValidatorTest.php      # Tahap 1
│   │   ├── CsrfTest.php           # Tahap 1
│   │   ├── PasswordTest.php       # Tahap 1
│   │   ├── HtmlSanitizerTest.php  # Tahap 3
│   │   ├── QuizScoringTest.php    # Tahap 3 (skor, kelulusan, aturan poin per role)
│   │   └── PointFormulaTest.php   # Tahap 4
│   └── Integration/
│       ├── SchemaTest.php         # Tahap 1 (tabel, FK, index, seed)
│       ├── AuthFlowTest.php       # Tahap 1 (registrasi, login, rate limit, akun nonaktif)
│       ├── UserManagementTest.php # Tahap 2 (pengguna, role, sekolah/kelas, kategori)
│       ├── PasswordResetTest.php  # Tahap 2 (reset admin, session_version, profil)
│       ├── LearningQuizTest.php   # Tahap 3 (materi, progres, attempt, poin siswa/masyarakat)
│       ├── DepositFlowTest.php    # Tahap 4 (setoran, verifikasi, poin, rollback)
│       ├── AnalyticsTest.php      # Tahap 5 (angka nyata, filter demo)
│       └── SecurityAccessTest.php # Tahap 6 (RBAC, IDOR, CSRF, header)
├── .env.example
├── .gitignore
├── bootstrap.php
├── GEMINI.md
└── docs/
    ├── PROJECT_BLUEPRINT.md
    └── IMPLEMENTATION_PLAN.md
```

## 4. ERD

```mermaid
erDiagram
    ROLES ||--o{ USERS : "role_id"
    SCHOOLS ||--o{ CLASSES : "school_id"
    SCHOOLS ||--o{ USERS : "school_id"
    CLASSES ||--o{ USERS : "class_id"
    USERS ||--o{ LEARNING_MODULES : "created_by"
    USERS ||--o{ QUIZZES : "created_by"
    USERS ||--o{ LEARNING_PROGRESS : "user_id"
    USERS ||--o{ QUIZ_ATTEMPTS : "user_id"
    USERS ||--o{ WASTE_DEPOSITS : "user_id (penyetor)"
    USERS ||--o{ WASTE_DEPOSITS : "verified_by (admin)"
    USERS ||--o{ ECO_POINT_TRANSACTIONS : "user_id"
    USERS ||--o{ AUDIT_LOGS : "user_id"
    LEARNING_MODULES ||--o{ QUIZZES : "module_id"
    LEARNING_MODULES ||--o{ LEARNING_PROGRESS : "module_id"
    QUIZZES ||--o{ QUIZ_QUESTIONS : "quiz_id"
    QUIZZES ||--o{ QUIZ_ATTEMPTS : "quiz_id"
    QUIZ_QUESTIONS ||--o{ QUIZ_OPTIONS : "question_id"
    QUIZ_ATTEMPTS ||--o{ QUIZ_ATTEMPT_ANSWERS : "attempt_id"
    QUIZ_QUESTIONS ||--o{ QUIZ_ATTEMPT_ANSWERS : "question_id"
    QUIZ_OPTIONS ||--o{ QUIZ_ATTEMPT_ANSWERS : "option_id"
    WASTE_CATEGORIES ||--o{ WASTE_DEPOSITS : "category_id"
    WASTE_DEPOSITS ||--o| ECO_POINT_TRANSACTIONS : "referensi hadiah poin"

    ROLES {
        tinyint id PK
        varchar name UK
        varchar label
    }
    USERS {
        bigint id PK
        tinyint role_id FK
        bigint school_id FK
        bigint class_id FK
        varchar name
        varchar email UK
        varchar password_hash
        varchar phone
        int eco_points_balance
        int session_version
        tinyint is_active
        tinyint is_demo
        datetime last_login_at
        datetime created_at
        datetime updated_at
    }
    SCHOOLS {
        bigint id PK
        varchar name
        varchar npsn UK
        varchar address
        varchar phone
        varchar email
        tinyint is_demo
    }
    CLASSES {
        bigint id PK
        bigint school_id FK
        varchar name
        tinyint is_demo
    }
    LEARNING_MODULES {
        bigint id PK
        bigint created_by FK
        varchar title
        varchar slug UK
        varchar category
        varchar summary
        longtext content
        smallint estimated_minutes
        varchar cover_image
        smallint order_position
        tinyint is_published
        tinyint is_demo
        datetime published_at
    }
    QUIZZES {
        bigint id PK
        bigint module_id FK
        bigint created_by FK
        varchar title
        varchar description
        tinyint passing_score
        smallint time_limit_minutes
        smallint reward_points
        tinyint is_published
        tinyint is_demo
    }
    QUIZ_QUESTIONS {
        bigint id PK
        bigint quiz_id FK
        text question_text
        smallint order_position
    }
    QUIZ_OPTIONS {
        bigint id PK
        bigint question_id FK
        varchar option_text
        tinyint is_correct
        tinyint order_position
    }
    QUIZ_ATTEMPTS {
        bigint id PK
        bigint quiz_id FK
        bigint user_id FK
        decimal score
        smallint correct_count
        smallint total_questions
        tinyint passed
        enum status
        datetime started_at
        datetime submitted_at
    }
    QUIZ_ATTEMPT_ANSWERS {
        bigint id PK
        bigint attempt_id FK
        bigint question_id FK
        bigint option_id FK
        tinyint is_correct
    }
    LEARNING_PROGRESS {
        bigint id PK
        bigint user_id FK
        bigint module_id FK
        enum status
        datetime last_viewed_at
        datetime completed_at
    }
    WASTE_CATEGORIES {
        bigint id PK
        varchar name UK
        varchar slug UK
        varchar description
        enum unit
        decimal eco_points_per_unit
        tinyint is_active
    }
    WASTE_DEPOSITS {
        bigint id PK
        bigint user_id FK
        bigint category_id FK
        decimal quantity
        enum unit
        decimal points_per_unit
        varchar note
        varchar photo_path
        enum status
        varchar rejection_reason
        bigint verified_by FK
        datetime verified_at
        int points_awarded
        tinyint is_demo
        datetime created_at
        datetime updated_at
    }
    ECO_POINT_TRANSACTIONS {
        bigint id PK
        bigint user_id FK
        int amount
        int balance_after
        enum type
        varchar reference_type
        bigint reference_id
        varchar description
        bigint created_by FK
        datetime created_at
    }
    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        varchar action
        varchar entity_type
        bigint entity_id
        json metadata
        varchar ip_address
        datetime created_at
    }
    LOGIN_ATTEMPTS {
        bigint id PK
        varchar email
        varchar ip_address
        tinyint success
        datetime attempted_at
    }
```

## 5. Daftar tabel dan relasi

Semua tabel: InnoDB, `utf8mb4`, `utf8mb4_unicode_ci`. Semua tabel transaksi memakai `created_at`/`updated_at` DATETIME.

**Jumlah tabel: 19** (skema aktif `database/schema.sql`). Rincian per tahap:
- Tahap 1 (6): `roles`, `schools`, `classes`, `users`, `login_attempts`, `audit_logs`.
- Tahap 2 (1): `waste_categories` (ditambah kolom `users.session_version`).
- Tahap 3 (7): `learning_modules`, `quizzes`, `quiz_questions`, `quiz_options`, `quiz_attempts`, `quiz_attempt_answers`, `learning_progress`.
- Tahap 4 (5): `waste_banks`, `waste_bank_categories`, `waste_submissions`, `waste_submission_items`, `eco_point_transactions` (revisi 25 Des 2026, lihat bagian 14). Tabel lama `waste_deposits` (5.12) tidak lagi dibuat oleh skema baru; bila ada di database lama, tabel itu menjadi arsip dan datanya dimigrasikan otomatis ke `waste_submissions` + `waste_submission_items`.
- Tahap 5–7 (0): dashboard dan analitik memakai tabel yang sudah ada.

Nomor subbagian: 5.1–5.14 adalah rancangan awal, 5.15–5.16 adalah tabel yang ditambahkan pada Tahap 1, 5.17 ringkasan relasi, 5.18 definisi Bank Sampah Digital.

### 5.1 `roles`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | TINYINT UNSIGNED PK AI | |
| name | VARCHAR(20) NOT NULL UNIQUE | `admin`, `guru`, `siswa`, `masyarakat` |
| label | VARCHAR(50) NOT NULL | Nama tampilan |

Isi awal (seeder): 4 role di atas. Tidak boleh ada pendaftaran role di luar daftar ini.

### 5.2 `users`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| role_id | TINYINT UNSIGNED NOT NULL | FK → `roles.id` ON DELETE RESTRICT ON UPDATE CASCADE |
| name | VARCHAR(100) NOT NULL | |
| email | VARCHAR(150) NOT NULL UNIQUE | disimpan lowercase |
| password_hash | VARCHAR(255) NOT NULL | hasil `password_hash(PASSWORD_DEFAULT)` |
| phone | VARCHAR(20) NULL | |
| school_id | BIGINT UNSIGNED NULL | FK → `schools.id` ON DELETE SET NULL ON UPDATE CASCADE; diisi untuk guru/siswa yang terdaftar di sekolah (Tahap 1) |
| class_id | BIGINT UNSIGNED NULL | FK → `classes.id` ON DELETE SET NULL ON UPDATE CASCADE; hanya untuk siswa; kelas wajib milik sekolah yang sama dengan `school_id` (dicek di aplikasi) (Tahap 1) |
| eco_points_balance | INT UNSIGNED NOT NULL DEFAULT 0 | saldo poin (cache dari buku besar, wajib diperbarui dalam transaksi); hanya untuk siswa/masyarakat |
| session_version | INT UNSIGNED NOT NULL DEFAULT 0 | dinaikkan setiap kata sandi direset/diganti; sesi dengan versi lama ditolak (ditambahkan Tahap 2; belum ada di Tahap 1) |
| is_active | TINYINT(1) NOT NULL DEFAULT 1 | 0 = akun dinonaktifkan admin |
| is_demo | TINYINT(1) NOT NULL DEFAULT 0 | 1 = akun demo |
| last_login_at | DATETIME NULL | |
| created_at, updated_at | DATETIME NOT NULL | |

Index: `UNIQUE(email)`, `INDEX(role_id, is_active)`, `INDEX(school_id)`, `INDEX(class_id)`, `INDEX(is_demo)`.
Relasi: satu role punya banyak user; satu sekolah punya banyak user; satu kelas punya banyak siswa. User tidak dihapus fisik (RESTRICT dari tabel lain); admin menonaktifkan.
Catatan Tahap 2: `session_version` ditambahkan lewat `ALTER TABLE` idempoten (cek `information_schema`) dan memperbarui `database/schema.sql`. Bukan tabel baru.

### 5.3 `login_attempts`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| email | VARCHAR(150) NOT NULL | |
| ip_address | VARCHAR(45) NOT NULL | |
| success | TINYINT(1) NOT NULL | |
| attempted_at | DATETIME NOT NULL | |

Index: `INDEX(email, attempted_at)`, `INDEX(ip_address, attempted_at)`.
Fungsi: pembatasan percobaan login (maks. 5 gagal per email+IP dalam 15 menit) dan audit login. Tanpa foreign key (email bisa tidak terdaftar).

### 5.4 `learning_modules`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| created_by | BIGINT UNSIGNED NOT NULL | FK → `users.id` RESTRICT |
| title | VARCHAR(150) NOT NULL | |
| slug | VARCHAR(180) NOT NULL UNIQUE | dibuat dari title, unik |
| category | VARCHAR(60) NOT NULL | mis. "Pemilahan Sampah", "Kompos", "Daur Ulang" |
| summary | VARCHAR(255) NOT NULL | ringkasan singkat |
| content | LONGTEXT NOT NULL | HTML terbatas, disanitasi `HtmlSanitizer` saat disimpan |
| estimated_minutes | SMALLINT UNSIGNED NULL | estimasi waktu baca |
| cover_image | VARCHAR(255) NULL | path relatif di `public/uploads/modules/` |
| order_position | SMALLINT UNSIGNED NOT NULL DEFAULT 0 | urutan tampil |
| is_published | TINYINT(1) NOT NULL DEFAULT 0 | |
| is_demo | TINYINT(1) NOT NULL DEFAULT 0 | |
| published_at | DATETIME NULL | |
| created_at, updated_at | DATETIME NOT NULL | |

Index: `UNIQUE(slug)`, `INDEX(is_published, order_position)`, `INDEX(created_by)`.
Aturan hapus: modul yang sudah punya quiz/attempt/progress tidak dihapus; cukup di-unpublish (FK RESTRICT).

### 5.5 `quizzes`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| module_id | BIGINT UNSIGNED NOT NULL | FK → `learning_modules.id` ON DELETE RESTRICT |
| created_by | BIGINT UNSIGNED NOT NULL | FK → `users.id` RESTRICT |
| title | VARCHAR(150) NOT NULL | |
| description | VARCHAR(255) NULL | |
| passing_score | TINYINT UNSIGNED NOT NULL DEFAULT 70 | persen 0–100 |
| time_limit_minutes | SMALLINT UNSIGNED NULL | NULL = tanpa batas waktu |
| reward_points | SMALLINT UNSIGNED NOT NULL DEFAULT 10 | poin untuk kelulusan pertama; hanya diberikan kepada role siswa/masyarakat (lihat 5.10 dan 5.13) |
| is_published | TINYINT(1) NOT NULL DEFAULT 0 | |
| is_demo | TINYINT(1) NOT NULL DEFAULT 0 | |
| created_at, updated_at | DATETIME NOT NULL | |

Index: `INDEX(module_id)`, `INDEX(is_published)`.

### 5.6 `quiz_questions`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| quiz_id | BIGINT UNSIGNED NOT NULL | FK → `quizzes.id` ON DELETE CASCADE |
| question_text | TEXT NOT NULL | |
| order_position | SMALLINT UNSIGNED NOT NULL DEFAULT 0 | |
| created_at, updated_at | DATETIME NOT NULL | |

Index: `INDEX(quiz_id, order_position)`.
Aturan: quiz terbit minimal 1 soal; setiap soal punya 2–4 opsi dan tepat 1 opsi benar (tipe pilihan tunggal).

### 5.7 `quiz_options`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| question_id | BIGINT UNSIGNED NOT NULL | FK → `quiz_questions.id` ON DELETE CASCADE |
| option_text | VARCHAR(255) NOT NULL | |
| is_correct | TINYINT(1) NOT NULL DEFAULT 0 | tidak pernah dikirim ke browser sebelum submit |
| order_position | TINYINT UNSIGNED NOT NULL DEFAULT 0 | |

Index: `INDEX(question_id, order_position)`.

### 5.8 `quiz_attempts`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| quiz_id | BIGINT UNSIGNED NOT NULL | FK → `quizzes.id` RESTRICT |
| user_id | BIGINT UNSIGNED NOT NULL | FK → `users.id` RESTRICT |
| score | DECIMAL(5,2) NOT NULL DEFAULT 0 | persen 0–100 |
| correct_count | SMALLINT UNSIGNED NOT NULL DEFAULT 0 | |
| total_questions | SMALLINT UNSIGNED NOT NULL | snapshot jumlah soal saat mulai |
| passed | TINYINT(1) NOT NULL DEFAULT 0 | |
| status | ENUM('in_progress','submitted') NOT NULL DEFAULT 'in_progress' | |
| started_at | DATETIME NOT NULL | |
| submitted_at | DATETIME NULL | |

Index: `INDEX(user_id, quiz_id)`, `INDEX(quiz_id, status)`.
Aturan: satu user boleh mencoba ulang. Percobaan `in_progress` lama (lewat batas waktu) otomatis dianggap gagal saat diakses. Admin dan guru boleh mengerjakan quiz sebagai pratinjau konten; attempt dicatat atas nama mereka, tetapi tidak mendapat poin, tidak membuat/mengubah `learning_progress`, dan tidak dihitung dalam analitik quiz.

### 5.9 `quiz_attempt_answers`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| attempt_id | BIGINT UNSIGNED NOT NULL | FK → `quiz_attempts.id` ON DELETE CASCADE |
| question_id | BIGINT UNSIGNED NOT NULL | FK → `quiz_questions.id` RESTRICT |
| option_id | BIGINT UNSIGNED NOT NULL | FK → `quiz_options.id` RESTRICT |
| is_correct | TINYINT(1) NOT NULL DEFAULT 0 | |

Index: `UNIQUE(attempt_id, question_id)`, `INDEX(option_id)`.
Fungsi: mencegah satu jawaban ganda per soal dan menyimpan jawaban untuk halaman hasil.

### 5.10 `learning_progress`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| user_id | BIGINT UNSIGNED NOT NULL | FK → `users.id` ON DELETE CASCADE |
| module_id | BIGINT UNSIGNED NOT NULL | FK → `learning_modules.id` ON DELETE CASCADE |
| status | ENUM('in_progress','completed') NOT NULL DEFAULT 'in_progress' | |
| last_viewed_at | DATETIME NOT NULL | |
| completed_at | DATETIME NULL | |

Index: `UNIQUE(user_id, module_id)`, `INDEX(module_id, status)`.
Aturan selesai: modul tanpa quiz → tombol "Tandai selesai"; modul dengan quiz → otomatis selesai saat quiz terkait lulus pertama kali. Persentase progres dihitung dari jumlah modul terbit yang berstatus `completed`. Progres hanya dicatat untuk role siswa dan masyarakat; admin/guru yang membuka materi atau mencoba quiz tidak membuat baris progres.

### 5.11 `waste_categories`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| name | VARCHAR(80) NOT NULL UNIQUE | mis. "Plastik PET", "Kertas", "Organik" |
| slug | VARCHAR(100) NOT NULL UNIQUE | |
| description | VARCHAR(255) NULL | contoh barang |
| unit | ENUM('kg','item','liter') NOT NULL DEFAULT 'kg' | satuan setoran |
| eco_points_per_unit | DECIMAL(8,2) NOT NULL | poin per satuan, >= 0 |
| is_active | TINYINT(1) NOT NULL DEFAULT 1 | kategori nonaktif tidak bisa dipilih |
| created_at, updated_at | DATETIME NOT NULL | |

Index: `UNIQUE(name)`, `UNIQUE(slug)`, `INDEX(is_active)`.
Seeder awal: daftar kategori standar (Organik, Kertas, Plastik PET, Plastik HDPE, Kaca, Logam, Elektronik) dengan poin awal. Admin dapat mengubah poin. Ini konfigurasi, bukan data statistik.

### 5.12 `waste_deposits` (arsip Tahap 4 versi awal — tidak dipakai runtime)

> Catatan revisi 25 Des 2026: tabel ini tidak lagi dibuat oleh `database/schema.sql` dan tidak dipakai aplikasi. Database lama yang masih memilikinya akan dimigrasikan otomatis oleh `scripts/install.php` ke `waste_submissions` + `waste_submission_items` (lihat bagian 14). Definisi di bawah dipertahankan sebagai catatan sejarah.
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| user_id | BIGINT UNSIGNED NOT NULL | FK → `users.id` RESTRICT (penyetor) |
| category_id | BIGINT UNSIGNED NOT NULL | FK → `waste_categories.id` RESTRICT |
| quantity | DECIMAL(10,2) NOT NULL | > 0 |
| unit | ENUM('kg','item','liter') NOT NULL | snapshot satuan kategori saat submit |
| points_per_unit | DECIMAL(8,2) NOT NULL | snapshot tarif poin saat submit |
| note | VARCHAR(255) NULL | |
| photo_path | VARCHAR(255) NULL | bukti foto di `public/uploads/deposits/` |
| status | ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' | versi arsip; tabel baru `waste_submissions` memakai `pending`, `approved`, `completed`, `rejected` (bagian 14) |
| rejection_reason | VARCHAR(255) NULL | wajib saat reject (5–255 karakter) |
| verified_by | BIGINT UNSIGNED NULL | FK → `users.id` ON DELETE SET NULL |
| verified_at | DATETIME NULL | |
| points_awarded | INT UNSIGNED NOT NULL DEFAULT 0 | 0 untuk pending/rejected |
| is_demo | TINYINT(1) NOT NULL DEFAULT 0 | |
| created_at, updated_at | DATETIME NOT NULL | |

Index: `INDEX(user_id, created_at)`, `INDEX(status, created_at)`, `INDEX(category_id)`, `INDEX(verified_by)`.
Aturan poin: `points_awarded = round(quantity × points_per_unit)` memakai snapshot tarif. Status hanya berubah dari `pending` → `approved`/`rejected`; status final tidak bisa diubah lagi.

### 5.13 `eco_point_transactions`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| user_id | BIGINT UNSIGNED NOT NULL | FK → `users.id` RESTRICT |
| amount | INT NOT NULL | positif = masuk, negatif = koreksi admin |
| balance_after | INT UNSIGNED NOT NULL | saldo setelah transaksi |
| type | ENUM('deposit_reward','quiz_reward','adjustment') NOT NULL | |
| reference_type | VARCHAR(30) NULL | `waste_submission` (Tahap 4 revisi), `waste_deposit` (arsip data lama), `quiz_attempt` |
| reference_id | BIGINT UNSIGNED NULL | id objek referensi |
| description | VARCHAR(255) NOT NULL | |
| created_by | BIGINT UNSIGNED NULL | FK → `users.id` ON DELETE SET NULL (untuk adjustment) |
| created_at | DATETIME NOT NULL | |

Index: `UNIQUE(reference_type, reference_id, user_id)` (idempotensi: satu referensi hanya menghasilkan satu hadiah per user), `INDEX(user_id, created_at)`.
Ini adalah buku besar Bank Sampah Digital. Saldo tidak boleh diubah tanpa baris di tabel ini. Koreksi admin tidak boleh membuat saldo negatif.
Aturan role poin: poin eco hanya untuk role `siswa` dan `masyarakat`. `quiz_reward` hanya untuk siswa/masyarakat yang lulus pertama kali pada satu quiz; admin dan guru tidak mendapat poin dari quiz (attempt mereka hanya pratinjau). `adjustment` hanya untuk siswa/masyarakat. `PointService` wajib memeriksa role penerima di dalam transaksi sebelum mencatat baris.

### 5.14 `audit_logs`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| user_id | BIGINT UNSIGNED NULL | FK → `users.id` ON DELETE SET NULL (pelaku) |
| action | VARCHAR(80) NOT NULL | mis. `deposit.approved`, `user.role_changed`, `module.published` |
| entity_type | VARCHAR(50) NULL | |
| entity_id | BIGINT UNSIGNED NULL | |
| metadata | JSON NULL | data ringkas sebelum/sesudah |
| ip_address | VARCHAR(45) NULL | |
| created_at | DATETIME NOT NULL | |

Index: `INDEX(user_id, created_at)`, `INDEX(action, created_at)`.
Dicatat oleh `AuditService` untuk aksi admin: verifikasi setoran, perubahan role, toggle pengguna, publikasi konten, koreksi poin.

### 5.15 `schools` (Tahap 1)
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| name | VARCHAR(150) NOT NULL | Nama sekolah |
| npsn | VARCHAR(20) NULL UNIQUE | Nomor pokok sekolah; boleh NULL (MySQL mengizinkan banyak NULL pada kolom unik) |
| address | VARCHAR(255) NULL | |
| phone | VARCHAR(30) NULL | |
| email | VARCHAR(150) NULL | |
| is_demo | TINYINT(1) NOT NULL DEFAULT 0 | 1 = sekolah demo |
| created_at, updated_at | DATETIME NOT NULL | |

Index: `UNIQUE(npsn)`, `INDEX(is_demo)`.

### 5.16 `classes` (Tahap 1)
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| school_id | BIGINT UNSIGNED NOT NULL | FK → `schools.id` ON DELETE RESTRICT ON UPDATE CASCADE |
| name | VARCHAR(50) NOT NULL | mis. "X IPA 1" |
| is_demo | TINYINT(1) NOT NULL DEFAULT 0 | 1 = kelas demo |
| created_at, updated_at | DATETIME NOT NULL | |

Index: `UNIQUE(school_id, name)`, `INDEX(school_id)`, `INDEX(is_demo)`.
Aturan: satu kelas milik satu sekolah; user dengan `class_id` harus memiliki `school_id` yang sama dengan kelasnya (dicek di aplikasi pada Tahap 2).

### 5.17 Ringkasan relasi

| Dari | Ke | Kardinalitas | ON DELETE |
|---|---|---|---|
| users.role_id | roles.id | banyak ke satu | RESTRICT |
| users.school_id | schools.id | banyak ke satu | SET NULL |
| users.class_id | classes.id | banyak ke satu | SET NULL |
| classes.school_id | schools.id | banyak ke satu | RESTRICT |
| learning_modules.created_by | users.id | banyak ke satu | RESTRICT |
| quizzes.module_id | learning_modules.id | banyak ke satu | RESTRICT |
| quizzes.created_by | users.id | banyak ke satu | RESTRICT |
| quiz_questions.quiz_id | quizzes.id | banyak ke satu | CASCADE |
| quiz_options.question_id | quiz_questions.id | banyak ke satu | CASCADE |
| quiz_attempts.quiz_id | quizzes.id | banyak ke satu | RESTRICT |
| quiz_attempts.user_id | users.id | banyak ke satu | RESTRICT |
| quiz_attempt_answers.attempt_id | quiz_attempts.id | banyak ke satu | CASCADE |
| quiz_attempt_answers.question_id | quiz_questions.id | banyak ke satu | RESTRICT |
| quiz_attempt_answers.option_id | quiz_options.id | banyak ke satu | RESTRICT |
| learning_progress.user_id | users.id | banyak ke satu | CASCADE |
| learning_progress.module_id | learning_modules.id | banyak ke satu | CASCADE |
| waste_deposits.user_id | users.id | banyak ke satu | RESTRICT |
| waste_deposits.category_id | waste_categories.id | banyak ke satu | RESTRICT |
| waste_deposits.verified_by | users.id | banyak ke satu | SET NULL |
| eco_point_transactions.user_id | users.id | banyak ke satu | RESTRICT |
| eco_point_transactions.created_by | users.id | banyak ke satu | SET NULL |
| audit_logs.user_id | users.id | banyak ke satu | SET NULL |

### 5.18 Definisi "Bank Sampah Digital"

Bank Sampah Digital adalah rekening per pengguna:

- **Saldo poin**: `users.eco_points_balance`.
- **Riwayat transaksi**: `eco_point_transactions`.
- **Setoran**: `waste_deposits` (pending → diverifikasi admin → poin masuk).
- **Halaman**: `/waste-bank` menampilkan saldo, riwayat poin, dan ringkasan setoran; `/deposits` menampilkan daftar dan form setoran.

Tidak perlu tabel rekening terpisah karena satu pengguna = satu rekening.

## 6. Daftar halaman berdasarkan role

### 6.1 Publik (tanpa login)

| Halaman | Path | Isi |
|---|---|---|
| Landing | `/` | Hero, penjelasan fitur, alur kerja (setor → verifikasi → poin), ringkasan dampak dari data nyata (jika data kosong tampil "Belum ada data" atau angka 0), tombol Masuk/Daftar |
| Masuk | `/login` | Form email + kata sandi. Ada petunjuk "Lupa kata sandi? Hubungi Admin" (tidak ada reset mandiri lewat email) |
| Daftar | `/register` | Form nama, email, kata sandi, konfirmasi, telepon (opsional). Role otomatis `masyarakat` |

### 6.2 Semua role (setelah login)

| Halaman | Path | Admin | Guru | Siswa | Masyarakat |
|---|---|---|---|---|---|
| Dashboard (dialihkan sesuai role) | `/dashboard` | ✓ | ✓ | ✓ | ✓ |
| Profil & ganti kata sandi | `/profile` | ✓ | ✓ | ✓ | ✓ |
| Daftar materi terbit | `/materials` | ✓ | ✓ | ✓ | ✓ |
| Detail materi | `/materials/{slug}` | ✓ | ✓ | ✓ | ✓ |
| Halaman mulai quiz | `/quizzes/{id}` | ✓ | ✓ | ✓ | ✓ |
| Mengerjakan quiz | `/attempts/{id}` | ✓ | ✓ | ✓ | ✓ |
| Hasil quiz | `/attempts/{id}/result` | ✓ | ✓ | ✓ | ✓ |
| Progres belajar saya | `/progress` | – | – | ✓ | ✓ |
| Bank Sampah Digital | `/waste-bank` | – | – | ✓ | ✓ |
| Setoran sampah (daftar, form, detail) | `/deposits`, `/deposits/create`, `/deposits/{id}` | – | – | ✓ | ✓ |

Catatan:
- Siswa dan masyarakat memakai halaman pembelajaran dan bank sampah yang sama. Path dashboard pembelajar saat ini `/learner/dashboard`; `/dashboard` hanya mengalihkan sesuai role.
- Admin dan guru boleh membuka `/materials`, `/materials/{slug}`, `/quizzes/{id}`, `/attempts/{id}`, `/attempts/{id}/result` untuk pratinjau konten. Attempt admin/guru tidak memberi poin, tidak mencatat progres, dan tidak dihitung di analitik quiz. Halaman `/progress`, `/waste-bank`, `/deposits*` khusus siswa dan masyarakat.

### 6.3 Admin (`/admin/*`)

| Halaman | Path | Fungsi |
|---|---|---|
| Dashboard admin | `/admin/dashboard` | Ringkasan: jumlah pengguna aktif per role, setoran pending, total sampah terverifikasi, total poin, materi & quiz terbit |
| Manajemen pengguna | `/admin/users` | Daftar, filter role/status, cari |
| Tambah pengguna | `/admin/users/create` | Buat akun dengan role apa pun |
| Edit pengguna | `/admin/users/{id}/edit` | Ubah data, role, sekolah/kelas, status aktif; reset kata sandi (kata sandi sementara baru; sesi lama dibatalkan lewat `session_version`). Admin tidak dapat mereset kata sandi akunnya sendiri di sini (pakai `/profile/password`) |
| Kategori sampah | `/admin/waste-categories` | Daftar, tambah, edit, aktif/nonaktif |
| Materi (termasuk draft) | `/admin/materials` | Daftar, buat, edit, publikasikan |
| Quiz | `/admin/quizzes` | Daftar, buat, edit, publikasikan |
| Soal quiz | `/admin/quizzes/{id}/edit` | Kelola soal dan opsi (tambah, edit, hapus) |
| Verifikasi setoran | `/admin/deposits` | Filter status, cari; detail di `/admin/deposits/{id}` |
| Detail setoran | `/admin/deposits/{id}` | Data + foto, tombol Setujui / Tolak (dengan alasan) |
| Analitik lingkungan | `/admin/analytics` | Grafik dan tabel dari data nyata: sampah per kategori, tren bulanan, kontributor teratas, penyelesaian materi, rata-rata skor quiz; filter periode; opsi tampilkan data demo dengan label |
| Audit log | `/admin/audit-logs` | Riwayat aksi penting |

Catatan sekolah dan kelas: data sekolah/kelas Tahap 1 berasal dari `seed_demo.sql` (2 sekolah demo, 4 kelas demo; dimuat hanya dengan `install.php --demo`). Admin memilih sekolah/kelas yang tersedia saat membuat atau mengedit pengguna. CRUD sekolah/kelas oleh admin tidak termasuk MVP (di luar 65 route); bila waktu tersisa dapat ditambahkan tanpa mengubah route yang ada.

### 6.4 Guru (`/guru/*`)

| Halaman | Path | Fungsi |
|---|---|---|
| Dashboard guru | `/guru/dashboard` | Ringkasan sekolah sendiri: nama sekolah, jumlah kelas, jumlah siswa aktif (aktif Tahap 1) |
| Data sekolah | `/guru/schools/{school}` | Profil sekolah dan daftar kelas (baca saja). Hanya sekolah sendiri; sekolah lain → 403 (aktif Tahap 1) |
| Daftar siswa | `/guru/students` | Filter sekolah/kelas, cari; hanya siswa di sekolah sendiri; kolom progres belajar, rata-rata quiz, saldo poin (Tahap 5) |
| Detail siswa | `/guru/students/{id}` | Progres per materi, riwayat quiz, riwayat setoran (baca saja); siswa sekolah lain → 403 (Tahap 5) |
| Setoran siswa | `/guru/deposits` | Daftar setoran siswa sekolah sendiri (baca saja) (Tahap 5) |

Guru tidak dapat mengubah data. Semua data guru dibatasi ke `users.school_id` milik guru: middleware `school` untuk parameter `{school}`, dan filter sekolah pada query daftar. Pembuatan materi oleh guru ditunda (keputusan bagian 10 nomor 2).

## 7. Daftar route

Format middleware: `G` = Guest (sudah login dialihkan ke dashboard), `A` = Auth, `C` = CSRF (untuk POST), `R:x` = Role, `school` = batas sekolah guru.

**Jumlah route: 65.** Rincian: 7.1 Publik & autentikasi = 6; 7.2 Umum = 18; 7.3 Admin = 36; 7.4 Guru = 5. Sebanyak 11 route sudah aktif pada Tahap 1 (daftar di 11.2); 54 route dikerjakan pada Tahap 2–7. Tabel 7.5 (halaman error) bukan route terdaftar.

### 7.1 Publik dan autentikasi

| Method | Path | Handler | Middleware | Keterangan |
|---|---|---|---|---|
| GET | `/` | `HomeController@index` | – | Landing |
| GET | `/login` | `AuthController@showLogin` | G | |
| POST | `/login` | `AuthController@login` | G, C | Rate limit 5 gagal / 15 menit |
| GET | `/register` | `AuthController@showRegister` | G | |
| POST | `/register` | `AuthController@register` | G, C | Role `masyarakat` |
| POST | `/logout` | `AuthController@logout` | A, C | |

Catatan lupa kata sandi: tidak ada route reset mandiri dan tidak ada pengiriman email di MVP. Halaman `/login` menampilkan petunjuk agar pengguna menghubungi Admin sekolah. Admin mereset kata sandi lewat `POST /admin/users/{id}/reset-password` (7.3).

### 7.2 Umum (semua role login)

| Method | Path | Handler | Middleware | Keterangan |
|---|---|---|---|---|
| GET | `/dashboard` | `DashboardController@index` | A | Alihkan: admin → `/admin/dashboard`, guru → `/guru/dashboard`, lainnya → dashboard pembelajar |
| GET | `/profile` | `ProfileController@edit` | A | |
| POST | `/profile` | `ProfileController@update` | A, C | |
| POST | `/profile/password` | `ProfileController@updatePassword` | A, C | Wajib kata sandi lama; menaikkan `session_version` sehingga sesi lain ikut berakhir |
| GET | `/materials` | `MaterialController@index` | A | Hanya `is_published = 1` |
| GET | `/materials/{slug}` | `MaterialController@show` | A | Catat `learning_progress` |
| POST | `/materials/{id}/complete` | `ProgressController@complete` | A, C | Hanya modul tanpa quiz |
| GET | `/quizzes/{id}` | `QuizController@show` | A | Info quiz, syarat, tombol mulai |
| POST | `/quizzes/{id}/attempts` | `QuizController@start` | A, C | Buat attempt `in_progress` |
| GET | `/attempts/{id}` | `AttemptController@show` | A | Soal tanpa `is_correct`; pemilik saja |
| POST | `/attempts/{id}/submit` | `AttemptController@submit` | A, C | Hitung skor; poin hanya untuk siswa/masyarakat pada kelulusan pertama |
| GET | `/attempts/{id}/result` | `AttemptController@result` | A | Pemilik saja |
| GET | `/progress` | `ProgressController@index` | A, R:siswa,masyarakat | |
| GET | `/waste-bank` | `WalletController@index` | A, R:siswa,masyarakat | |
| GET | `/deposits` | `DepositController@index` | A, R:siswa,masyarakat | Hanya milik sendiri |
| GET | `/deposits/create` | `DepositController@create` | A, R:siswa,masyarakat | |
| POST | `/deposits` | `DepositController@store` | A, C, R:siswa,masyarakat | |
| GET | `/deposits/{id}` | `DepositController@show` | A, R:siswa,masyarakat | Pemilik saja |

Catatan pratinjau admin/guru: route `/materials`, `/materials/{slug}`, `/quizzes/{id}`, `/attempts/{id}`, `/attempts/{id}/result` memakai middleware `A` (semua role login). Khusus admin dan guru, attempt bersifat pratinjau: tidak mendapat poin, tidak membuat/mengubah `learning_progress`, dan tidak dihitung di analitik quiz. Route `/progress`, `/waste-bank`, dan `/deposits*` tetap khusus siswa dan masyarakat.

### 7.3 Admin (`R:admin`)

| Method | Path | Handler | Keterangan |
|---|---|---|---|
| GET | `/admin/dashboard` | `Admin\DashboardController@index` | |
| GET | `/admin/users` | `Admin\UserController@index` | |
| GET | `/admin/users/create` | `Admin\UserController@create` | |
| POST | `/admin/users` | `Admin\UserController@store` | C |
| GET | `/admin/users/{id}/edit` | `Admin\UserController@edit` | |
| POST | `/admin/users/{id}` | `Admin\UserController@update` | C; cegah admin menonaktifkan/menurunkan role dirinya sendiri |
| POST | `/admin/users/{id}/toggle` | `Admin\UserController@toggle` | C |
| POST | `/admin/users/{id}/reset-password` | `Admin\UserController@resetPassword` | C; kata sandi sementara baru (min. 8 karakter, huruf + angka), naikkan `session_version`, audit log `user.password_reset`; tolak untuk akun sendiri |
| GET | `/admin/waste-categories` | `Admin\WasteCategoryController@index` | |
| GET | `/admin/waste-categories/create` | `Admin\WasteCategoryController@create` | |
| POST | `/admin/waste-categories` | `Admin\WasteCategoryController@store` | C |
| GET | `/admin/waste-categories/{id}/edit` | `Admin\WasteCategoryController@edit` | |
| POST | `/admin/waste-categories/{id}` | `Admin\WasteCategoryController@update` | C |
| POST | `/admin/waste-categories/{id}/toggle` | `Admin\WasteCategoryController@toggle` | C |
| GET | `/admin/materials` | `Admin\ModuleController@index` | |
| GET | `/admin/materials/create` | `Admin\ModuleController@create` | |
| POST | `/admin/materials` | `Admin\ModuleController@store` | C |
| GET | `/admin/materials/{id}/edit` | `Admin\ModuleController@edit` | |
| POST | `/admin/materials/{id}` | `Admin\ModuleController@update` | C |
| POST | `/admin/materials/{id}/toggle-publish` | `Admin\ModuleController@togglePublish` | C |
| GET | `/admin/quizzes` | `Admin\QuizController@index` | |
| GET | `/admin/quizzes/create` | `Admin\QuizController@create` | |
| POST | `/admin/quizzes` | `Admin\QuizController@store` | C |
| GET | `/admin/quizzes/{id}/edit` | `Admin\QuizController@edit` | Menampilkan daftar soal |
| POST | `/admin/quizzes/{id}` | `Admin\QuizController@update` | C |
| POST | `/admin/quizzes/{id}/toggle-publish` | `Admin\QuizController@togglePublish` | C; tolak jika belum ada soal |
| POST | `/admin/quizzes/{id}/questions` | `Admin\QuizController@storeQuestion` | C; simpan soal + opsi dalam transaksi |
| GET | `/admin/questions/{id}/edit` | `Admin\QuizController@editQuestion` | |
| POST | `/admin/questions/{id}` | `Admin\QuizController@updateQuestion` | C; transaksi |
| POST | `/admin/questions/{id}/delete` | `Admin\QuizController@deleteQuestion` | C; tolak jika sudah dipakai attempt |
| GET | `/admin/deposits` | `Admin\DepositController@index` | Filter `?status=` |
| GET | `/admin/deposits/{id}` | `Admin\DepositController@show` | |
| POST | `/admin/deposits/{id}/approve` | `Admin\DepositController@approve` | C; transaksi + poin |
| POST | `/admin/deposits/{id}/reject` | `Admin\DepositController@reject` | C; alasan wajib |
| GET | `/admin/analytics` | `Admin\AnalyticsController@index` | Filter `?from=&to=&include_demo=` |
| GET | `/admin/audit-logs` | `Admin\AuditLogController@index` | |

Semua route admin memakai middleware `A, R:admin`; semua POST juga `C`.

### 7.4 Guru (`R:guru`)

| Method | Path | Handler | Keterangan |
|---|---|---|---|
| GET | `/guru/dashboard` | `Guru\DashboardController@index` | Tahap 1 (aktif) |
| GET | `/guru/schools/{school}` | `Guru\SchoolController@show` | Tahap 1 (aktif); middleware `school`; guru hanya sekolah sendiri, admin boleh semua |
| GET | `/guru/students` | `Guru\StudentController@index` | Tahap 5; filter sekolah/kelas; hanya siswa sekolah sendiri |
| GET | `/guru/students/{id}` | `Guru\StudentController@show` | Tahap 5; hanya siswa sekolah sendiri |
| GET | `/guru/deposits` | `Guru\StudentController@deposits` | Tahap 5; baca saja; hanya siswa sekolah sendiri |

Semua route guru memakai middleware `A, R:guru`, kecuali `/guru/schools/{school}` yang memakai `A, R:guru,admin, school`.

### 7.5 Halaman error

| Kode | View | Kapan |
|---|---|---|
| 403 | `errors/403.php` | Role tidak berwenang / bukan pemilik |
| 404 | `errors/404.php` | Route atau data tidak ada |
| 405 | `errors/405.php` | Method tidak diizinkan |
| 500 | `errors/500.php` | Kesalahan server (detail ke log) |

### 7.6 Rancangan keamanan per aturan

| Ancaman | Kontrol |
|---|---|
| SQL injection | PDO prepared statement; nama tabel/kolom tidak pernah dari input; whitelist untuk urutan/arah sort |
| XSS | `e()` di semua output; `HtmlSanitizer` berbasis whitelist DOMDocument untuk konten materi; CSP dasar |
| CSRF | Token per session, input `_token`, verifikasi `hash_equals` di middleware untuk semua POST |
| Session fixation | `session_regenerate_id(true)` saat login dan logout |
| Session hijacking | Cookie `httponly`, `samesite=Lax`, `secure` di HTTPS, idle timeout (default 60 menit) |
| Brute force login | Catat `login_attempts`, blokir 15 menit setelah 5 kegagalan per email+IP, pesan generik |
| Broken access control / IDOR | Middleware role di server; cek pemilik attempt, deposit, progres; admin tidak bisa menonaktifkan diri sendiri |
| Bocor kunci jawaban | Query opsi tanpa `is_correct` untuk halaman pengerjaan; penilaian hanya di server |
| Poin ganda | Transaksi + `SELECT ... FOR UPDATE` + unique index referensi hadiah |
| Race verifikasi ganda | Lock baris setoran, cek status `pending` di dalam transaksi |
| Upload berbahaya | Validasi MIME dengan `finfo`, whitelist jpg/png/webp, maks 2 MB, nama acak, `.htaccess` tolak PHP di folder uploads |
| Akun nonaktif tetap masuk | Auth middleware memuat ulang user dari DB tiap request dan cek `is_active` |
| Enumerasi email | Pesan login/daftar generik |
| Lupa kata sandi | Tidak ada reset mandiri lewat email; reset hanya oleh Admin, wajib CSRF, dicatat di audit log; kata sandi sementara tidak ditampilkan di halaman publik |
| Sesi lama setelah reset/ganti kata sandi | `users.session_version` dinaikkan saat kata sandi berubah; `Auth::user()` menolak sesi yang versinya tidak cocok |
| Poin untuk admin/guru | `PointService` cek role penerima sebelum memberi `quiz_reward`, `deposit_reward`, atau `adjustment`; hanya `siswa` dan `masyarakat` |
| Error membocorkan detail | `display_errors=0` di produksi, halaman 500 generik |
| Kode rahasia bocor | `.env` di `.gitignore`; akun admin awal dibuat dari env, bukan hardcode |

## 8. Rencana pengujian per tahap

Daftar file uji final (14 file uji + runner; sama dengan bagian 3): 6 unit (`ValidatorTest`, `CsrfTest`, `PasswordTest`, `HtmlSanitizerTest`, `QuizScoringTest`, `PointFormulaTest`) dan 8 integrasi (`SchemaTest`, `AuthFlowTest`, `UserManagementTest`, `PasswordResetTest`, `LearningQuizTest`, `DepositFlowTest`, `AnalyticsTest`, `SecurityAccessTest`). Semua dijalankan lewat `php tests/run.php`.

| Tahap | File uji | Cara uji | Kriteria keberhasilan |
|---|---|---|---|
| 1. Fondasi & autentikasi | `run.php`, `TestCase.php`, `Unit/ValidatorTest.php`, `Unit/CsrfTest.php`, `Unit/PasswordTest.php`, `Integration/SchemaTest.php`, `Integration/AuthFlowTest.php` (sudah ada) | `php -l`; `php scripts/install.php`; `php tests/run.php`; uji HTTP: daftar, login, logout, CSRF, RBAC, batas sekolah | 6 tabel + FK + index terbentuk; 84 assertion lulus; 74 pemeriksaan HTTP lulus; log error kosong |
| 2. Pengguna, profil, reset, kategori | `Integration/UserManagementTest.php`, `Integration/PasswordResetTest.php`; perbarui `Integration/SchemaTest.php` untuk kolom `session_version` | Admin buat/edit pengguna (termasuk sekolah/kelas), nonaktifkan, reset kata sandi; pengguna ganti kata sandi di profil; CRUD kategori | Perubahan tersimpan di DB; sesi lama batal setelah reset/ganti kata sandi; admin tidak bisa menonaktifkan/menurunkan role dirinya sendiri; kategori nonaktif tidak bisa dipilih |
| 3. Materi, quiz, progres | `Unit/HtmlSanitizerTest.php`, `Unit/QuizScoringTest.php`, `Integration/LearningQuizTest.php` | Admin buat materi draft → terbit; siswa baca materi dan kerjakan quiz; admin dan guru mencoba quiz; kirim jawaban lewat POST langsung | Draft tidak terlihat siswa; opsi benar tidak ada di HTML sebelum submit; skor benar; siswa/masyarakat dapat poin sekali saat lulus pertama; admin/guru tidak dapat poin, tidak membuat progres, tidak masuk analitik; kunci jawaban tidak bocor |
| 4. Bank sampah digital | `Unit/PointFormulaTest.php`, `Integration/DepositFlowTest.php` | Siswa/masyarakat setor dengan dan tanpa foto; admin setujui/tolak; klik setujui dua kali; unggah file .php yang diganti nama .jpg | Poin = `round(qty × points_per_unit)` snapshot; saldo = buku besar; verifikasi ganda ditolak; file berbahaya ditolak; rollback tidak mengubah saldo; admin/guru tidak mendapat `deposit_reward` |
| 5. Dashboard, analitik, guru | `Integration/AnalyticsTest.php` | Isi data uji nyata; bandingkan angka analitik dengan query SQL manual; uji filter tanggal dan opsi demo; guru buka daftar siswa dan sekolah sendiri | Angka cocok dengan DB; analitik quiz hanya menghitung attempt siswa/masyarakat; data demo tidak masuk tanpa opsi; guru hanya baca dan hanya sekolah sendiri |
| 6. Keamanan, UI, data demo, dokumentasi | `Integration/SecurityAccessTest.php`; `php tests/run.php` penuh | Checklist keamanan 7.6, RBAC semua route admin, IDOR, CSRF, header, tampilan 375/768/1280px, verifikasi seed demo terpisah (sudah dipisah pada review Tahap 1) | Semua pemeriksaan keamanan lulus; data demo tidak berjalan di produksi tanpa izin; tidak ada tombol mati; `APP_DEBUG=false` tanpa error di log |
| 7. Uji akhir & rilis | Tidak ada file uji baru; jalankan `php tests/run.php` dan uji asap manual di hosting | Satu siklus penuh di URL produksi; cek backup dapat diimpor | Semua alur utama berjalan di produksi; 14 file uji lulus; backup aman |

## 9. Identifikasi risiko

### 9.1 Risiko keamanan

| Risiko | Dampak | Mitigasi |
|---|---|---|
| SQL injection | Tinggi | Prepared statement; whitelist sort/filter; code review query |
| XSS pada konten materi | Tinggi | Sanitasi HTML saat simpan + CSP; escape di luar konten |
| CSRF | Sedang | Token per session + middleware |
| Session fixation/hijacking | Tinggi | Regenerasi ID, cookie aman, idle timeout |
| IDOR attempt/deposit | Tinggi | Cek pemilik di controller/service |
| Eskalasi role lewat registrasi | Tinggi | Role registrasi dikunci `masyarakat`; role hanya diubah admin |
| Kunci jawaban bocor | Sedang | Tidak kirim `is_correct` ke client; skor dihitung di server |
| Poin ganda / race | Sedang | Transaksi, row lock, unique index |
| Upload file berbahaya | Tinggi | Whitelist MIME, rename acak, folder uploads tanpa eksekusi PHP |
| Brute force login | Sedang | Rate limit + audit |
| Akun admin default lemah | Tinggi | Admin dibuat dari `.env`, wajib ganti kata sandi setelah login pertama (fitur ganti kata sandi) |
| Error bocor stack trace | Sedang | `APP_DEBUG=false`, log ke file |
| Data rahasia masuk git | Sedang | `.env` di `.gitignore`; `.env.example` tanpa nilai |
| Akun demo aktif di produksi | Rendah (setelah review Tahap 1) | Data dan akun demo dipindah ke `seed_demo.sql` (review Tahap 1); installer default tidak memuatnya, `--demo` ditolak saat `APP_ENV=production`. Tahap 6 memverifikasi tidak ada akun demo di produksi |
| Lupa kata sandi tanpa email | Rendah | Reset hanya oleh Admin lewat halaman pengguna; login menampilkan petunjuk menghubungi Admin; sesi lama dibatalkan lewat `session_version` |

### 9.2 Risiko pengerjaan

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Waktu hanya 7 hari (24–30 Des) | Tinggi | Scope MVP dibekukan; AI scanner dikeluarkan; fitur non-esensial ditunda |
| `mod_rewrite` tidak aktif di hosting | Sedang | Fallback `?r=` didukung router |
| Perbedaan versi PHP/MySQL di komputer dan hosting | Sedang | Target PHP >= 8.1, MySQL >= 8 / MariaDB >= 10.4; uji di hosting lebih awal jika memungkinkan |
| Data hilang saat pengembangan | Tinggi | Backup database sebelum perubahan besar; migrasi hanya menambah |
| Scope creep | Tinggi | Semua tambahan di luar blueprint masuk daftar "nanti", tidak dikerjakan sebelum MVP selesai |
| Satu developer sakit / kelelahan | Sedang | Prioritas berurutan; setiap hari berakhir dengan kondisi aplikasi bisa dijalankan |
| Data demo tercampur statistik | Sedang | Flag `is_demo`, dikecualikan default, seed terpisah dan manual |
| UI tidak responsif di ponsel | Sedang | Uji tampilan 375px setiap akhir tahap; komponen Bootstrap grid |

## 10. Keputusan yang disetujui (23 Desember 2026)

Keputusan 1–4 disetujui pemilik proyek pada 23 Desember 2026. Keputusan 5–7 adalah penajaman v1.2 yang berlaku untuk Tahap 2 dan seterusnya.

1. Role registrasi mandiri = `masyarakat`; `guru` dan `siswa` dibuat/diubah oleh Admin. (Disetujui)
2. Guru hanya memantau (baca saja) di MVP; pembuatan materi oleh guru ditunda. (Disetujui)
3. AI waste scanner tidak masuk MVP; jika waktu tersisa, dibuat sebagai fitur eksperimen berlabel jelas, bukan hasil karangan. (Disetujui)
4. Password admin awal berasal dari `.env`, bukan nilai tetap di kode. (Disetujui)
5. Lupa kata sandi: tidak ada reset mandiri lewat email. Admin mereset kata sandi pengguna lewat `POST /admin/users/{id}/reset-password` (Tahap 2); pengguna juga dapat mengganti kata sandi sendiri lewat `/profile/password` dengan verifikasi kata sandi lama. Setiap perubahan kata sandi menaikkan `users.session_version` sehingga semua sesi lama tidak berlaku.
6. Poin eco (`deposit_reward`, `quiz_reward`) hanya untuk role `siswa` dan `masyarakat`. Admin dan guru boleh mengerjakan quiz sebagai pratinjau konten, tetapi tidak mendapat poin, tidak mencatat progres, dan tidak dihitung dalam analitik quiz. Koreksi poin (`adjustment`) hanya untuk siswa/masyarakat.
7. Daftar file uji mengikuti bagian 3 dan 8: 14 file uji (6 unit, 8 integrasi) ditambah `tests/run.php` dan `tests/TestCase.php`. Tahap 1 sudah membuat 5 file uji; 9 file sisanya dibuat pada Tahap 2–6.

## 11. Revisi Tahap 1 (v1.1, 23 Desember 2026)

Revisi ini menggantikan bagian blueprint yang disebut di bawah dan mengikuti instruksi Tahap 1 dari pemilik proyek.

### 11.1 Skema database

- Sumber skema: `database/schema.sql` dan `database/seed.sql` (bukan folder `migrations/` per file). Keduanya aman dijalankan ulang dan tidak berisi `DROP`/`DELETE`.
- Tabel yang sudah dibuat pada Tahap 1: `roles`, `schools`, `classes`, `users`, `login_attempts`, `audit_logs`.
- Tabel baru `schools`: id, name, npsn (unik, boleh NULL), address, phone, email, is_demo, timestamps.
- Tabel baru `classes`: id, school_id (FK → schools, RESTRICT), name, is_demo, timestamps; unik `(school_id, name)`.
- Perubahan `users`: tambah `school_id` (FK → schools, SET NULL) dan `class_id` (FK → classes, SET NULL); kolom teks `institution` dan `class_name` dari blueprint awal tidak dibuat. Kolom lain tetap: role_id, name, email (unik), password_hash, phone, eco_points_balance, is_active, is_demo, last_login_at, timestamps.
- Relasi tambahan: `schools 1—N classes`, `schools 1—N users`, `classes 1—N users`. Keselarasan `class_id` dengan `school_id` dicek di aplikasi.
- Tabel pembelajaran, quiz, bank sampah, dan analitik tetap mengikuti rancangan bagian 5 dan ditambahkan pada tahap berikutnya. Total 16 tabel (Tahap 1 = 6, Tahap 3 = 7, Tahap 4 = 3).

### 11.2 Route tambahan

| Method | Path | Handler | Middleware | Keterangan |
|---|---|---|---|---|
| GET | `/guru/schools/{school}` | `Guru\SchoolController@show` | `auth`, `role:guru,admin`, `school` | Data sekolah (baca saja). Guru hanya boleh sekolah sendiri (users.school_id); sekolah lain → 403. Admin boleh semua. |

Selain route di atas, Tahap 1 mengaktifkan route: GET `/`, GET+POST `/login`, GET+POST `/register`, POST `/logout`, GET `/dashboard`, GET `/admin/dashboard`, GET `/guru/dashboard`, GET `/learner/dashboard`. Bersama `/guru/schools/{school}`, totalnya **11 route aktif** dari 65 route rencana. Dashboard pembelajar memakai path `/learner/dashboard`.

### 11.3 Akun dan seed

- Role di `seed.sql`: admin (1), guru (2), siswa (3), masyarakat (4).
- `seed_demo.sql` membuat 2 sekolah demo, 4 kelas demo, dan 6 akun demo (guru1, guru2, siswa1, siswa2, siswa3, warga1) dengan domain `@demo.ecocycle.test`, `is_demo = 1`. Kata sandi demo terdokumentasi di `README.md`. File ini hanya dimuat jika flag `--demo` dipakai (atau impor manual) dan ditolak saat `APP_ENV=production`.
- Akun admin tidak ada di `seed.sql`; dibuat oleh `scripts/install.php` dari `ADMIN_EMAIL` + `ADMIN_PASSWORD` di `.env` (atau kata sandi acak yang ditampilkan satu kali).
- Instalasi: `php scripts/install.php` (buat database, jalankan schema + seed role, buat admin) atau `php scripts/install.php --demo` untuk menambah data demo; bisa juga impor manual lalu `php scripts/install.php --admin-only`. Panduan di `README.md`.

### 11.4 Tambahan keamanan yang diterapkan

- Akun dengan `is_active = 0` yang sedang login langsung kehilangan sesi; sesi dibersihkan sehingga tidak hidup lagi bila akun diaktifkan kembali.
- Registrasi memaksa role `masyarakat` di server; email dinormalisasi ke huruf kecil.
- Rate limit login: 5 kegagalan dalam 15 menit per email + IP (tabel `login_attempts`).
- Middleware `school` memeriksa parameter route `{school}` terhadap `users.school_id` milik guru.

### 11.5 Dokumen dan lokasi file

- `README.md` ditambahkan sesuai kriteria penerimaan Tahap 1.
- `app/Helpers/` Tahap 1: `functions.php`, `Csrf.php`, `Validator.php`. `Upload.php` dan `HtmlSanitizer.php` menyusul pada tahap materi/setoran.
- `app/Core/` Tahap 1: `Env`, `Config`, `Database`, `Request`, `Response`, `Router`, `View`, `Session`, `Auth`, `HttpException`.

## 12. Revisi v1.2 — penajaman sebelum Tahap 2 (23 Desember 2026)

Perubahan v1.2 (nomor 1–4) tidak mengubah hasil Tahap 1 yang sudah diuji. Nomor 5 mencatat perbaikan kode dari review Tahap 1 pada hari yang sama.

1. **Lupa kata sandi**: diputuskan reset oleh Admin lewat `POST /admin/users/{id}/reset-password` (Tahap 2); tidak ada reset mandiri lewat email dan tidak ada tabel baru. Semua sesi lama pengguna dibatalkan dengan menaikkan `users.session_version`. Pengguna juga dapat mengganti kata sandi sendiri lewat `/profile/password` dengan verifikasi kata sandi lama. Rujukan: 5.2, 6.1, 6.3, 7.3, 7.6, 9.1, 10 nomor 5.
2. **Poin quiz**: ditegaskan hanya untuk siswa dan masyarakat. Admin dan guru boleh mencoba quiz sebagai pratinjau, tanpa poin, tanpa progres, dan tidak dihitung dalam analitik quiz. Rujukan: 5.5, 5.8, 5.10, 5.13, 6.2, 6.3, 7.2, 7.6, 10 nomor 6.
3. **Daftar file uji**: diseragamkan antara struktur folder (bagian 3), rencana pengujian (bagian 8), `GEMINI.md` bagian 5, dan `docs/IMPLEMENTATION_PLAN.md` tiap tahap. Total 14 file uji (6 unit, 8 integrasi) ditambah `tests/run.php` dan `tests/TestCase.php`. Nama lama `Unit/SecurityTest.php` dan `Integration/FlowTest.php` tidak dipakai lagi.
4. **Jumlah tabel dan route**: 16 tabel (Tahap 1 = 6, Tahap 3 = 7, Tahap 4 = 3; Tahap 2 hanya menambah kolom `users.session_version`) dan 65 route (11 aktif Tahap 1, 54 untuk Tahap 2–7; rincian 6 + 18 + 36 + 5). Ringkasan di bagian atas dokumen, bagian 5, 7, dan 8 memakai angka ini. Angka ringkasan lama (15 tabel, 59 route) tidak dipakai lagi.
5. **Review kode Tahap 1 (23 Desember 2026)**:
   - Seed demo dipisah ke `database/seed_demo.sql`; `install.php` hanya memuatnya dengan flag `--demo` dan menolak `--demo` saat `APP_ENV=production`. `seed.sql` kini hanya berisi role. Instalasi default bersih dari akun demo. Pemisahan yang sebelumnya dijadwalkan Tahap 6 dimajukan ke review Tahap 1.
   - Penanganan file statis PHP built-in server memakai `realpath` dan memeriksa bahwa file berada di dalam folder `public/`.
   - Query ganda saat login dihapus: controller memakai data pengguna yang sudah dikembalikan `AuthService`.
   - Query jumlah siswa per kelas disederhanakan dari subquery berkorelasi menjadi satu query agregat dengan `LEFT JOIN` + `GROUP BY`; `User::countsByRole()` memakai prepared statement untuk parameter mode demo.
   - Method, helper, dan kunci config yang tidak dipakai dihapus (`Request::query`, `Request::userAgent`, `Session::forgetFlash`, `Session::allFlash`, `Auth::refresh`, `Database::reset`, helper `current_user`, kunci `password_min_length`/`password_max_length`).
   - `SchemaTest` hanya memeriksa data demo jika data demo terpasang; tanpa `--demo` bagian itu dilewati. Jumlah tabel (16) dan route (65) tidak berubah.
   - Hasil uji ulang (23 Des): `php -l` 64 file bersih; `php tests/run.php` lulus 85 assertion dengan `--demo` (tanpa `--demo`: 73 lulus, 1 dilewati); uji HTTP end-to-end 41 pemeriksaan lulus; `storage/logs/app.log` kosong.

## 13. Catatan pelaksanaan Tahap 2–6 dan pengujian runtime (25 Desember 2026)

Tahap 2–6 selesai diimplementasikan dan diuji runtime dengan PHP 8.3.38 + MariaDB 10.11 (portable, di folder temp). Hasil akhir: `php -l` 136 file PHP bersih; `php tests/run.php` **401 assertion lulus, 0 gagal, 0 dilewati** dengan data demo; uji HTTP end-to-end Tahap 4 (61 pemeriksaan) dan Tahap 5 (33 pemeriksaan) lulus; `storage/logs/app.log` kosong.

- **Skema**: 16 tabel terbentuk. `waste_categories` dibuat Tahap 2 dan diisi 7 kategori awal di `seed.sql` (bukan data demo). Tahap 4 menambah `waste_deposits` dan `eco_point_transactions`. Seluruh FK + index sesuai bagian 5; `SchemaTest` memeriksa 16 tabel, kolom `session_version`, kolom `explanation`, FK `waste_deposits` (3) dan `eco_point_transactions` (2), serta unique index hadiah poin.
- **Route**: 69 route aktif (65 route rencana ditambah route pendukung seperti `GET /admin/users/{id}`, `GET /admin/deposits/{id}`, `POST /admin/waste-categories/{id}/delete`, serta halaman publik/pratinjau). Semua route admin memakai `auth` + `role:admin`; semua POST memakai `csrf` (diperiksa otomatis oleh `SecurityAccessTest`).
- **Poin**: `PointService::calculateDepositPoints = round(quantity × points_per_unit)` (pembulatan setengah ke atas) dari snapshot setoran. `awardDepositReward` menolak role selain `siswa`/`masyarakat` dan menulis buku besar + saldo dalam satu transaksi; kategori bertarif 0 disetujui tanpa baris buku besar. Verifikasi ganda ditolak oleh status + unique index.
- **Kuis**: tidak memberi poin (`reward_points = 0`), pembahasan (`quiz_questions.explanation`) tampil di halaman hasil. Attempt admin/guru tidak membuat `learning_progress` dan tidak dihitung `AnalyticsService::quizStats`.
- **Data demo**: `seed_demo.sql` kini memuat 2 sekolah, 4 kelas, 6 akun, dan 8 setoran contoh (4 disetujui, 2 menunggu, 2 ditolak) + 4 baris buku besar poin yang konsisten dengan saldo akun demo. Semua `is_demo = 1`; seed idempoten (guard derived table) dan tetap ditolak saat `APP_ENV=production`.
- **Keamanan**: CSP di `Response.php` dan `public/.htaccess` disamakan menjadi `default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'` (inline style diizinkan untuk komponen Bootstrap; inline script tetap dilarang). Router kini melayani `HEAD` lewat handler `GET`.
- **Belum diverifikasi**: tampilan visual responsif (375/768/1280px) belum dicek di browser; Tahap 7 (deploy hosting, `.env` produksi, backup, uji asap produksi) belum dilakukan.

## 14. Revisi Tahap 4 — Smart Waste Management & Digital Waste Bank (25 Desember 2026)

Revisi ini menggantikan rancangan Tahap 4 versi awal (`waste_deposits` satu kategori per setoran) dengan alur bank sampah dan pengajuan multi-item. Kode Tahap 5–6 lama dipertahankan dan diadaptasi ke sumber data baru (`waste_submissions`).

**Skema baru (5 tabel Tahap 4; total 19 tabel):**
- `waste_banks`: bank sampah (`id`, `name` UNIQUE, `slug` UNIQUE, `address`, `city`, `phone`, `operating_hours`, `description`, `is_active`, `created_at`, `updated_at`). Seed: `bank-sampah-induk`, `bank-sampah-sekolah`, `bank-sampah-komunitas`.
- `waste_bank_categories`: kategori yang diterima tiap bank + tarif (`bank_id`, `category_id`, `eco_points_per_unit` DECIMAL(8,2) >= 0, `is_active`; UNIQUE `(bank_id, category_id)`, CHECK `chk_bank_categories_rate`). Seed berisi 16 mapping tarif.
- `waste_submissions`: pengajuan setoran (`user_id`, `bank_id`, `note`, `photo_path`, `status` ENUM `pending/approved/completed/rejected`, `estimated_points`, `points_awarded`, `rejection_reason`, `verified_by`, `verified_at`, `completed_by`, `completed_at`, `legacy_deposit_id` UNIQUE, `is_demo`, `created_at`, `updated_at`).
- `waste_submission_items`: item pengajuan (`submission_id` CASCADE, `category_id`, `unit`, `estimated_weight`, `actual_weight`, `points_per_unit`, `estimated_points`, `points_awarded`; UNIQUE `(submission_id, category_id)`, CHECK berat > 0 / 0,01–1000 untuk berat aktual). `unit` dan `points_per_unit` adalah snapshot saat pengajuan dibuat.
- `eco_point_transactions`: tabel lama dipertahankan; referensi baru `reference_type = 'waste_submission'`, `reference_id = waste_submissions.id`, unique index `uq_point_tx_reference` mencegah hadiah ganda.

**Alur status:** `pending → approved` (Admin mengisi berat aktual tiap item) → `completed` (Admin menyelesaikan; poin diberikan sekali); `pending → rejected` (alasan 5–255 karakter, tanpa poin). `completed`/`rejected` final. Poin = `Σ round(berat_aktual × points_per_unit)` per item, dihitung server dari data DB, hanya untuk role `siswa`/`masyarakat`, ditulis bersama pembaruan `users.eco_points_balance` dalam satu transaksi.

**Migrasi data lama:** `scripts/install.php` memanggil `migrateLegacyDeposits()` setelah `seed.sql` dan sebelum `seed_demo.sql`: baris `waste_deposits` disalin ke `waste_submissions` (bank `bank-sampah-induk`, status lama dipetakan, `completed` untuk status `approved`, `legacy_deposit_id` diisi) + satu item per baris; buku besar lama (`waste_deposit`) dan saldo tidak diubah. `seed_demo.sql` hanya menambah data demo baru jika belum ada pengajuan demo hasil migrasi (`legacy_deposit_id IS NOT NULL`), sehingga tidak membuat poin ganda.

**Route baru:** `GET /waste-banks`, `GET /waste-banks/{id}` (semua role login); `GET /admin/waste-banks`, `GET /admin/waste-banks/create`, `POST /admin/waste-banks`, `GET /admin/waste-banks/{id}/edit`, `POST /admin/waste-banks/{id}`, `POST /admin/waste-banks/{id}/toggle`, `GET+POST /admin/waste-banks/{id}/categories`; `POST /admin/deposits/{id}/complete`. Total route aktif menjadi 80.

**Berkas utama:** model `WasteBank`, `WasteBankCategory`, `WasteSubmission`, `WasteSubmissionItem`, `WasteCategory` (ubah hitungan pemakaian); service `SubmissionService`, `PointService` (adaptasi), `AnalyticsService` (adaptasi query completed); controller `BankController`, `SubmissionController`, `Admin/WasteBankController`, `Admin/SubmissionController` (baru), `WalletController`, `Learner/DashboardController`, `Guru/DashboardController`, `Guru/StudentController`, `Admin/DashboardController` (adaptasi); view `learner/banks/*`, `admin/waste-banks/*`, `learner/deposits/*`, `admin/deposits/*` (tulis ulang), dashboard/wallet/guru/sidebar/analytics (adaptasi); `public/assets/js/deposit-form.js`. File lama Tahap 4 (`WasteDeposit.php`, `DepositService.php`, `DepositController.php`, `Admin/DepositController.php`) dihapus.

**Pengujian:** `php tests/run.php` → **517 lulus, 0 gagal, 0 dilewati** (14 file uji). Uji HTTP end-to-end Tahap 4 revisi → **85 pemeriksaan lulus**; `storage/logs/app.log` kosong. Instalasi fresh `--demo` di DB temp: 19 tabel, 8 pengajuan, 9 item, 4 buku besar, saldo 29/29/22/12; instalasi ulang tidak menggandakan data.

**Keterbatasan:** laporan cetak/ekspor PDF belum ada; tampilan visual responsif belum dicek di browser; verifikasi kepemilikan pengajuan untuk guru dibatasi `users.school_id` (pengajuan masyarakat tidak tampil di guru); Tahap 7 (deploy) belum dilakukan.
