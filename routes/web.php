<?php

declare(strict_types=1);

/**
 * Daftar route ECOCYCLE.
 * Format: [METHOD, PATH, [Controller::class, method], middleware[]]
 * Middleware: guest, auth, csrf, role:nama_role1,nama_role2, school, penerima_profile
 *
 * Role:
 *   - Pengguna   : masyarakat / siswa (data lama)
 *   - Guru       : penanggulangan yang membuat kuis & dapat menyetor sampah
 *   - Penerima   : penanggulangan yang menerima setoran & memberi koin
 *   - Penerbit   : admin (hanya melihat data)
 */

use App\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use App\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Controllers\Admin\ModuleController as AdminModuleController;
use App\Controllers\Admin\PenerimaController as AdminPenerimaController;
use App\Controllers\Admin\QuizController as AdminQuizController;
use App\Controllers\Admin\ReportController as AdminReportController;
use App\Controllers\Admin\SchoolController as AdminSchoolController;
use App\Controllers\Admin\SubmissionController as AdminSubmissionController;
use App\Controllers\Admin\UserController as AdminUserController;
use App\Controllers\Admin\WasteBankController as AdminWasteBankController;
use App\Controllers\Admin\WasteCategoryController as AdminWasteCategoryController;
use App\Controllers\Admin\WithdrawalController as AdminWithdrawalController;
use App\Controllers\AttemptController;
use App\Controllers\AuthController;
use App\Controllers\BankController;
use App\Controllers\DashboardController;
use App\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Controllers\Guru\QuizController as GuruQuizController;
use App\Controllers\Guru\SchoolController as GuruSchoolController;
use App\Controllers\Guru\StudentController as GuruStudentController;
use App\Controllers\HomeController;
use App\Controllers\Learner\DashboardController as LearnerDashboardController;
use App\Controllers\MaterialController;
use App\Controllers\Penerima\CategoryController as PenerimaCategoryController;
use App\Controllers\Penerima\DashboardController as PenerimaDashboardController;
use App\Controllers\Penerima\DepositController as PenerimaDepositController;
use App\Controllers\Penerima\ProfileController as PenerimaProfileController;
use App\Controllers\Penerima\WithdrawalController as PenerimaWithdrawalController;
use App\Controllers\ProfileController;
use App\Controllers\ProgressController;
use App\Controllers\ReceiverController;
use App\Controllers\QuizController;
use App\Controllers\SubmissionController;
use App\Controllers\WalletController;
use App\Controllers\WithdrawalController;

return [
    // Publik
    ['GET', '/', [HomeController::class, 'index'], []],

    // Autentikasi
    ['GET', '/login', [AuthController::class, 'showLogin'], ['guest']],
    ['POST', '/login', [AuthController::class, 'login'], ['guest', 'csrf']],
    ['GET', '/register', [AuthController::class, 'showRegister'], ['guest']],
    ['POST', '/register', [AuthController::class, 'register'], ['guest', 'csrf']],
    ['POST', '/logout', [AuthController::class, 'logout'], ['auth', 'csrf']],

    // Umum (semua role login)
    ['GET', '/dashboard', [DashboardController::class, 'index'], ['auth']],
    ['GET', '/profile', [ProfileController::class, 'edit'], ['auth']],
    ['POST', '/profile', [ProfileController::class, 'update'], ['auth', 'csrf']],
    ['POST', '/profile/password', [ProfileController::class, 'updatePassword'], ['auth', 'csrf']],

    // Edukasi & Kuis — semua role login; admin/guru/penerima mode pratinjau tanpa progres
    ['GET', '/materials', [MaterialController::class, 'index'], ['auth']],
    ['GET', '/materials/{slug}', [MaterialController::class, 'show'], ['auth']],
    ['POST', '/materials/{id}/complete', [ProgressController::class, 'complete'], ['auth', 'csrf']],
    ['GET', '/quiz/join', [QuizController::class, 'joinForm'], ['auth']],
    ['POST', '/quiz/join', [QuizController::class, 'join'], ['auth', 'csrf']],
    ['GET', '/quizzes/{id}', [QuizController::class, 'show'], ['auth']],
    ['POST', '/quizzes/{id}/attempts', [QuizController::class, 'start'], ['auth', 'csrf']],
    ['GET', '/attempts/{id}', [AttemptController::class, 'show'], ['auth']],
    ['POST', '/attempts/{id}/submit', [AttemptController::class, 'submit'], ['auth', 'csrf']],
    ['GET', '/attempts/{id}/result', [AttemptController::class, 'result'], ['auth']],

    // Progres belajar — khusus pengguna
    ['GET', '/progress', [ProgressController::class, 'index'], ['auth', 'role:siswa,masyarakat']],

    // Penerbit (admin) — tampilan data, hanya baca
    ['GET', '/admin/dashboard', [AdminDashboardController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/schools', [AdminSchoolController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/users', [AdminUserController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/users/create', [AdminUserController::class, 'create'], ['auth', 'role:admin']],
    ['POST', '/admin/users', [AdminUserController::class, 'store'], ['auth', 'role:admin', 'csrf']],
    ['GET', '/admin/users/{id}', [AdminUserController::class, 'show'], ['auth', 'role:admin']],
    ['GET', '/admin/users/{id}/edit', [AdminUserController::class, 'edit'], ['auth', 'role:admin']],
    ['POST', '/admin/users/{id}', [AdminUserController::class, 'update'], ['auth', 'role:admin', 'csrf']],
    ['POST', '/admin/users/{id}/toggle', [AdminUserController::class, 'toggle'], ['auth', 'role:admin', 'csrf']],
    ['POST', '/admin/users/{id}/reset-password', [AdminUserController::class, 'resetPassword'], ['auth', 'role:admin', 'csrf']],
    ['GET', '/admin/waste-categories', [AdminWasteCategoryController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/waste-categories/create', [AdminWasteCategoryController::class, 'create'], ['auth', 'role:admin']],
    ['POST', '/admin/waste-categories', [AdminWasteCategoryController::class, 'store'], ['auth', 'role:admin', 'csrf']],
    ['GET', '/admin/waste-categories/{id}/edit', [AdminWasteCategoryController::class, 'edit'], ['auth', 'role:admin']],
    ['POST', '/admin/waste-categories/{id}', [AdminWasteCategoryController::class, 'update'], ['auth', 'role:admin', 'csrf']],
    ['POST', '/admin/waste-categories/{id}/toggle', [AdminWasteCategoryController::class, 'toggle'], ['auth', 'role:admin', 'csrf']],
    ['POST', '/admin/waste-categories/{id}/delete', [AdminWasteCategoryController::class, 'delete'], ['auth', 'role:admin', 'csrf']],
    ['GET', '/admin/materials', [AdminModuleController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/materials/create', [AdminModuleController::class, 'create'], ['auth', 'role:admin']],
    ['POST', '/admin/materials', [AdminModuleController::class, 'store'], ['auth', 'role:admin', 'csrf']],
    ['GET', '/admin/materials/{id}/edit', [AdminModuleController::class, 'edit'], ['auth', 'role:admin']],
    ['POST', '/admin/materials/{id}', [AdminModuleController::class, 'update'], ['auth', 'role:admin', 'csrf']],
    ['POST', '/admin/materials/{id}/toggle-publish', [AdminModuleController::class, 'togglePublish'], ['auth', 'role:admin', 'csrf']],
    ['POST', '/admin/materials/{id}/delete', [AdminModuleController::class, 'delete'], ['auth', 'role:admin', 'csrf']],
    ['GET', '/admin/quizzes', [AdminQuizController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/quizzes/create', [AdminQuizController::class, 'create'], ['auth', 'role:admin']],
    ['POST', '/admin/quizzes', [AdminQuizController::class, 'store'], ['auth', 'role:admin', 'csrf']],
    ['GET', '/admin/quizzes/{id}/edit', [AdminQuizController::class, 'edit'], ['auth', 'role:admin']],
    ['POST', '/admin/quizzes/{id}', [AdminQuizController::class, 'update'], ['auth', 'role:admin', 'csrf']],
    ['POST', '/admin/quizzes/{id}/toggle-publish', [AdminQuizController::class, 'togglePublish'], ['auth', 'role:admin', 'csrf']],
    ['POST', '/admin/quizzes/{id}/questions', [AdminQuizController::class, 'storeQuestion'], ['auth', 'role:admin', 'csrf']],
    ['GET', '/admin/questions/{id}/edit', [AdminQuizController::class, 'editQuestion'], ['auth', 'role:admin']],
    ['POST', '/admin/questions/{id}', [AdminQuizController::class, 'updateQuestion'], ['auth', 'role:admin', 'csrf']],
    ['POST', '/admin/questions/{id}/delete', [AdminQuizController::class, 'deleteQuestion'], ['auth', 'role:admin', 'csrf']],
    ['GET', '/admin/analytics', [AdminAnalyticsController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/reports', [AdminReportController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/reports/export', [AdminReportController::class, 'export'], ['auth', 'role:admin']],
    ['GET', '/admin/audit-logs', [AdminAuditLogController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/waste-banks', [AdminWasteBankController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/waste-banks/create', [AdminWasteBankController::class, 'create'], ['auth', 'role:admin']],
    ['POST', '/admin/waste-banks', [AdminWasteBankController::class, 'store'], ['auth', 'role:admin', 'csrf']],
    ['GET', '/admin/waste-banks/{id}/edit', [AdminWasteBankController::class, 'edit'], ['auth', 'role:admin']],
    ['POST', '/admin/waste-banks/{id}', [AdminWasteBankController::class, 'update'], ['auth', 'role:admin', 'csrf']],
    ['POST', '/admin/waste-banks/{id}/toggle', [AdminWasteBankController::class, 'toggle'], ['auth', 'role:admin', 'csrf']],
    ['GET', '/admin/waste-banks/{id}/categories', [AdminWasteBankController::class, 'categories'], ['auth', 'role:admin']],
    ['POST', '/admin/waste-banks/{id}/categories', [AdminWasteBankController::class, 'updateCategories'], ['auth', 'role:admin', 'csrf']],

    // Penerbit — data setoran (hanya baca; koin diberikan penerima)
    ['GET', '/admin/deposits', [AdminSubmissionController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/deposits/{id}', [AdminSubmissionController::class, 'show'], ['auth', 'role:admin']],

    // Penerbit — data penanggulangan & penarikan koin
    ['GET', '/admin/penerima', [AdminPenerimaController::class, 'index'], ['auth', 'role:admin']],
    ['GET', '/admin/penerima/{id}', [AdminPenerimaController::class, 'show'], ['auth', 'role:admin']],
    ['GET', '/admin/withdrawals', [AdminWithdrawalController::class, 'index'], ['auth', 'role:admin']],

    // Guru — dashboard, setoran, dan kuis milik sendiri
    ['GET', '/guru/dashboard', [GuruDashboardController::class, 'index'], ['auth', 'role:guru']],
    ['GET', '/guru/quizzes', [GuruQuizController::class, 'index'], ['auth', 'role:guru']],
    ['GET', '/guru/quizzes/create', [GuruQuizController::class, 'create'], ['auth', 'role:guru']],
    ['POST', '/guru/quizzes', [GuruQuizController::class, 'store'], ['auth', 'role:guru', 'csrf']],
    ['GET', '/guru/quizzes/{id}/edit', [GuruQuizController::class, 'edit'], ['auth', 'role:guru']],
    ['POST', '/guru/quizzes/{id}', [GuruQuizController::class, 'update'], ['auth', 'role:guru', 'csrf']],
    ['POST', '/guru/quizzes/{id}/toggle-publish', [GuruQuizController::class, 'togglePublish'], ['auth', 'role:guru', 'csrf']],
    ['POST', '/guru/quizzes/{id}/questions', [GuruQuizController::class, 'storeQuestion'], ['auth', 'role:guru', 'csrf']],
    ['GET', '/guru/quizzes/{id}/results', [GuruQuizController::class, 'results'], ['auth', 'role:guru']],
    ['GET', '/guru/questions/{id}/edit', [GuruQuizController::class, 'editQuestion'], ['auth', 'role:guru']],
    ['POST', '/guru/questions/{id}', [GuruQuizController::class, 'updateQuestion'], ['auth', 'role:guru', 'csrf']],
    ['POST', '/guru/questions/{id}/delete', [GuruQuizController::class, 'deleteQuestion'], ['auth', 'role:guru', 'csrf']],
    // Rute lama monitoring sekolah (tidak tampil di menu)
    ['GET', '/guru/schools/{school}', [GuruSchoolController::class, 'show'], ['auth', 'role:guru,admin', 'school']],
    ['GET', '/guru/students', [GuruStudentController::class, 'index'], ['auth', 'role:guru']],
    ['GET', '/guru/students/{id}', [GuruStudentController::class, 'show'], ['auth', 'role:guru']],
    ['GET', '/guru/deposits', [GuruStudentController::class, 'deposits'], ['auth', 'role:guru']],

    // Penerima (penanggulangan penerima setoran)
    ['GET', '/penerima/profil', [PenerimaProfileController::class, 'edit'], ['auth', 'role:penerima']],
    ['POST', '/penerima/profil', [PenerimaProfileController::class, 'save'], ['auth', 'role:penerima', 'csrf']],
    ['GET', '/penerima/dashboard', [PenerimaDashboardController::class, 'index'], ['auth', 'role:penerima', 'penerima_profile']],
    ['GET', '/penerima/deposits', [PenerimaDepositController::class, 'index'], ['auth', 'role:penerima', 'penerima_profile']],
    ['GET', '/penerima/deposits/{id}', [PenerimaDepositController::class, 'show'], ['auth', 'role:penerima', 'penerima_profile']],
    ['POST', '/penerima/deposits/{id}/approve', [PenerimaDepositController::class, 'approve'], ['auth', 'role:penerima', 'penerima_profile', 'csrf']],
    ['POST', '/penerima/deposits/{id}/reject', [PenerimaDepositController::class, 'reject'], ['auth', 'role:penerima', 'penerima_profile', 'csrf']],
    ['POST', '/penerima/deposits/{id}/complete', [PenerimaDepositController::class, 'complete'], ['auth', 'role:penerima', 'penerima_profile', 'csrf']],
    ['GET', '/penerima/kategori', [PenerimaCategoryController::class, 'index'], ['auth', 'role:penerima', 'penerima_profile']],
    ['POST', '/penerima/kategori', [PenerimaCategoryController::class, 'update'], ['auth', 'role:penerima', 'penerima_profile', 'csrf']],
    ['GET', '/penerima/withdrawals', [PenerimaWithdrawalController::class, 'index'], ['auth', 'role:penerima', 'penerima_profile']],
    ['POST', '/penerima/withdrawals/{id}/approve', [PenerimaWithdrawalController::class, 'approve'], ['auth', 'role:penerima', 'penerima_profile', 'csrf']],
    ['POST', '/penerima/withdrawals/{id}/manual-paid', [PenerimaWithdrawalController::class, 'manualPaid'], ['auth', 'role:penerima', 'penerima_profile', 'csrf']],
    ['POST', '/penerima/withdrawals/{id}/reject', [PenerimaWithdrawalController::class, 'reject'], ['auth', 'role:penerima', 'penerima_profile', 'csrf']],

    // Pengguna
    ['GET', '/learner/dashboard', [LearnerDashboardController::class, 'index'], ['auth', 'role:siswa,masyarakat']],

    // Lokasi penerimaan sampah (semua role login)
    ['GET', '/waste-banks', [BankController::class, 'index'], ['auth']],
    ['GET', '/waste-banks/{id}', [BankController::class, 'show'], ['auth']],

    // Direktori penerima setoran (semua role login, hanya baca)
    ['GET', '/receivers', [ReceiverController::class, 'index'], ['auth']],
    ['GET', '/daftar-penerima', [ReceiverController::class, 'index'], ['auth']],
    ['GET', '/lokasi-penerima', [ReceiverController::class, 'index'], ['auth']],

    // Pengguna & guru — Bank Sampah Digital, pengajuan setoran, tarik koin
    ['GET', '/waste-bank', [WalletController::class, 'index'], ['auth', 'role:siswa,masyarakat,guru']],
    ['POST', '/withdrawals', [WithdrawalController::class, 'store'], ['auth', 'role:siswa,masyarakat,guru', 'csrf']],
    ['GET', '/deposits', [SubmissionController::class, 'index'], ['auth', 'role:siswa,masyarakat,guru']],
    ['GET', '/deposits/create', [SubmissionController::class, 'create'], ['auth', 'role:siswa,masyarakat,guru']],
    ['POST', '/deposits', [SubmissionController::class, 'store'], ['auth', 'role:siswa,masyarakat,guru', 'csrf']],
    ['GET', '/deposits/{id}', [SubmissionController::class, 'show'], ['auth', 'role:siswa,masyarakat,guru']],
];
