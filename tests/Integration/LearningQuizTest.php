<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\LearningModule;
use App\Models\LearningProgress;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttemptAnswer;
use App\Models\Role;
use App\Models\User;
use App\Services\QuizService;

TestCase::run('Integrasi: materi, kuis, pembahasan & progres belajar (Tahap 3)', static function (): void {
    $pdo = Database::connection();
    $suffix = bin2hex(random_bytes(4));
    $service = new QuizService();
    $createdUsers = [];
    $moduleId = null;
    $quizId = null;

    try {
        $adminRole = Role::findByName('admin');
        $siswaRole = Role::findByName('siswa');
        $guruRole = Role::findByName('guru');
        TestCase::assertTrue($adminRole !== null && $siswaRole !== null && $guruRole !== null, 'Role dasar tersedia');

        $adminId = User::create([
            'role_id' => (int) $adminRole['id'],
            'school_id' => null,
            'class_id' => null,
            'name' => 'Admin Edu Test',
            'email' => 'edua_' . $suffix . '@example.test',
            'password_hash' => password_hash('AdminPass123!', PASSWORD_DEFAULT),
            'phone' => null,
            'is_active' => 1,
            'is_demo' => 0,
        ]);
        $createdUsers[] = $adminId;

        $siswaId = User::create([
            'role_id' => (int) $siswaRole['id'],
            'school_id' => null,
            'class_id' => null,
            'name' => 'Siswa Edu Test',
            'email' => 'edus_' . $suffix . '@example.test',
            'password_hash' => password_hash('SiswaPass123!', PASSWORD_DEFAULT),
            'phone' => null,
            'is_active' => 1,
            'is_demo' => 0,
        ]);
        $createdUsers[] = $siswaId;

        $guruId = User::create([
            'role_id' => (int) $guruRole['id'],
            'school_id' => null,
            'class_id' => null,
            'name' => 'Guru Edu Test',
            'email' => 'edug_' . $suffix . '@example.test',
            'password_hash' => password_hash('GuruPass123!', PASSWORD_DEFAULT),
            'phone' => null,
            'is_active' => 1,
            'is_demo' => 0,
        ]);
        $createdUsers[] = $guruId;

        // 1. Buat materi draft -> tidak muncul di daftar terbit
        $slug = 'materi-uji-' . $suffix;
        $moduleId = LearningModule::create([
            'created_by' => $adminId,
            'title' => 'Materi Uji ' . $suffix,
            'slug' => $slug,
            'category' => 'Organik',
            'summary' => 'Ringkasan uji materi pembelajaran lingkungan.',
            'content' => '<p>Isi materi uji yang aman.</p>',
            'estimated_minutes' => 5,
            'cover_image' => '/assets/img/modules/organik.svg',
            'order_position' => 999,
            'is_published' => 0,
            'is_demo' => 0,
        ]);
        TestCase::assertTrue(LearningModule::findBySlug($slug, true) === null, 'Materi draft tidak tampil pada query publik/terbit');

        // Terbitkan materi
        LearningModule::setPublished($moduleId, 1);
        TestCase::assertTrue(LearningModule::findBySlug($slug, true) !== null, 'Materi terbit dapat dibuka pembelajar');

        // 2. Buat kuis draft tanpa soal -> tidak valid untuk dipublikasikan
        $quizId = Quiz::create([
            'module_id' => $moduleId,
            'created_by' => $adminId,
            'title' => 'Kuis Uji ' . $suffix,
            'description' => 'Kuis pengujian otomatis',
            'passing_score' => 70,
            'time_limit_minutes' => 10,
            'is_published' => 0,
            'is_demo' => 0,
        ]);
        TestCase::assertTrue(!Quiz::hasValidQuestions($quizId), 'Kuis tanpa soal ditolak publikasi');

        // Tambah 2 soal + opsi + pembahasan
        $q1 = Question::create($quizId, 'Apa itu sampah organik?', 'Sampah organik dapat terurai secara alami.', 1);
        $q1Correct = Option::create($q1, 'Sisa makanan dan daun', 1, 1);
        $q1Wrong = Option::create($q1, 'Kaleng aluminium', 0, 2);

        $q2 = Question::create($quizId, 'Apa arti R pertama dalam 3R?', 'Reduce berarti mengurangi timbulan sampah.', 2);
        $q2Correct = Option::create($q2, 'Reduce', 1, 1);
        $q2Wrong = Option::create($q2, 'Replace', 0, 2);

        TestCase::assertTrue(Quiz::hasValidQuestions($quizId), 'Kuis dengan 2 soal valid siap diterbitkan');
        Quiz::setPublished($quizId, 1);

        // 3. Anti-bocor kunci jawaban & pembahasan saat mengerjakan kuis
        $attemptQuestions = Question::forAttempt($quizId);
        TestCase::assertTrue(!array_key_exists('explanation', $attemptQuestions[0]), 'forAttempt() tidak menyertakan explanation');
        TestCase::assertTrue(!array_key_exists('is_correct', $attemptQuestions[0]['options'][0]), 'forAttempt() tidak menyertakan is_correct');

        // 4. Siswa mulai kuis -> submit benar semua -> lulus, progres completed, poin Eco tetap 0
        $start = $service->startAttempt($quizId, $siswaId, 'siswa');
        TestCase::assertTrue(($start['ok'] ?? false) === true, 'Siswa dapat memulai kuis');
        $attemptId = (int) $start['attempt_id'];

        $submit = $service->submitAttempt($attemptId, $siswaId, 'siswa', [
            $q1 => $q1Correct,
            $q2 => $q2Correct,
        ]);
        TestCase::assertTrue(($submit['ok'] ?? false) === true, 'Submit kuis berhasil');
        TestCase::assertSame(100.0, $submit['result']['score'] ?? -1, 'Skor benar semua = 100');
        TestCase::assertTrue(($submit['result']['passed'] ?? false) === true, 'Status lulus = true');

        // Submit ganda harus ditolak
        $doubleSubmit = $service->submitAttempt($attemptId, $siswaId, 'siswa', [$q1 => $q1Correct, $q2 => $q2Correct]);
        TestCase::assertTrue(($doubleSubmit['ok'] ?? true) === false, 'Submit ganda ditolak server');

        // Pembahasan tersedia di halaman hasil
        $details = QuizAttemptAnswer::detailedByAttempt($attemptId);
        TestCase::assertSame('Sampah organik dapat terurai secara alami.', $details[0]['explanation'] ?? null, 'Pembahasan tampil pada hasil kuis');

        // Progres belajar siswa tercatat completed
        $prog = LearningProgress::find($siswaId, $moduleId);
        TestCase::assertSame('completed', $prog['status'] ?? null, 'Lulus kuis menandai materi siswa completed');

        // Sesuai kebijakan Tahap 3, kuis TIDAK menambah poin Eco
        $siswaAfter = User::findWithRole($siswaId);
        TestCase::assertSame(0, (int) ($siswaAfter['eco_points_balance'] ?? -1), 'Saldo poin Eco siswa tetap 0 setelah lulus kuis');

        // 5. Guru mengerjakan kuis (pratinjau) -> tidak mencatat progres belajar
        $guruStart = $service->startAttempt($quizId, $guruId, 'guru');
        $guruAttemptId = (int) $guruStart['attempt_id'];
        $guruSubmit = $service->submitAttempt($guruAttemptId, $guruId, 'guru', [
            $q1 => $q1Correct,
            $q2 => $q2Correct,
        ]);
        TestCase::assertTrue(($guruSubmit['ok'] ?? false) === true, 'Guru dapat pratinjau mengerjakan kuis');
        TestCase::assertTrue(LearningProgress::find($guruId, $moduleId) === null, 'Pratinjau guru tidak membuat baris learning_progress');

        // 6. IDOR: guru tidak boleh submit attempt milik siswa
        $idorAttempt = $service->startAttempt($quizId, $siswaId, 'siswa');
        $idor = $service->submitAttempt((int) $idorAttempt['attempt_id'], $guruId, 'guru', [$q1 => $q1Wrong, $q2 => $q2Wrong]);
        TestCase::assertTrue(($idor['ok'] ?? true) === false && (int) ($idor['status'] ?? 0) === 403, 'IDOR submit attempt pengguna lain ditolak 403');
    } finally {
        if ($quizId !== null) {
            $pdo->prepare('DELETE FROM quiz_attempts WHERE quiz_id = ?')->execute([$quizId]);
            $pdo->prepare('DELETE FROM quizzes WHERE id = ?')->execute([$quizId]);
        }
        if ($moduleId !== null) {
            $pdo->prepare('DELETE FROM learning_progress WHERE module_id = ?')->execute([$moduleId]);
            $pdo->prepare('DELETE FROM learning_modules WHERE id = ?')->execute([$moduleId]);
        }
        foreach ($createdUsers as $uid) {
            $pdo->prepare('DELETE FROM audit_logs WHERE user_id = ? OR (entity_type = ? AND entity_id = ?)')
                ->execute([$uid, 'user', $uid]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
        }
    }
});
