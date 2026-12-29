<?php

declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\Upload;
use App\Helpers\Validator;
use App\Models\AuditLog;
use App\Models\LearningModule;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;

/**
 * Guru membuat kuis beserta soal dari awal (pertanyaan, opsi jawaban, jawaban benar,
 * gambar soal). Sistem memberi kode unik sehingga pengguna dapat bergabung lewat kode.
 * Guru hanya dapat mengelola kuis miliknya sendiri.
 */
final class QuizController
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'status' => trim((string) ($request->query['status'] ?? '')),
            'module_id' => trim((string) ($request->query['module_id'] ?? '')),
            'created_by' => (int) Auth::id(),
        ];
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;
        $pagination = Quiz::paginateAdmin($filters, $page, self::PER_PAGE);

        return view('guru/quizzes/index', [
            'title' => 'Kuis Saya',
            'quizzes' => $pagination['items'],
            'pagination' => $pagination,
            'filters' => $filters,
            'modules' => LearningModule::allForDropdown(),
        ]);
    }

    public function create(Request $request): Response
    {
        return view('guru/quizzes/form', [
            'title' => 'Buat Kuis Baru',
            'mode' => 'create',
            'quiz' => null,
            'modules' => LearningModule::allForDropdown(),
            'preselectedModule' => trim((string) ($request->query['module_id'] ?? '')),
            'extraScripts' => ['js/quiz-builder.js'],
        ]);
    }

    public function store(Request $request): Response
    {
        $input = $this->extractQuizInput($request);
        $error = $this->validateQuizInput($input);
        if ($error !== null) {
            return $this->failForm('/guru/quizzes/create', $error, $input);
        }
        if ($input['module_id'] !== '') {
            if (LearningModule::find((int) $input['module_id']) === null) {
                return $this->failForm('/guru/quizzes/create', 'Materi yang dipilih tidak ditemukan.', $input);
            }
            $moduleId = (int) $input['module_id'];
        } else {
            $firstModules = LearningModule::allForDropdown();
            if ($firstModules === []) {
                return $this->failForm('/guru/quizzes/create', 'Belum ada materi tersedia di sistem.', $input);
            }
            $moduleId = (int) $firstModules[0]['id'];
        }

        // Parse dan validasi soal inline (jika dikirim dari builder jumlah soal).
        $rawQuestions = $request->post['questions'] ?? [];
        $parsedQuestions = [];
        if (is_array($rawQuestions) && $rawQuestions !== []) {
            ksort($rawQuestions, SORT_NUMERIC);
            foreach ($rawQuestions as $num => $qData) {
                if (!is_array($qData)) {
                    continue;
                }
                $qNum = (int) $num;
                $qText = trim((string) ($qData['text'] ?? ''));
                if ($qText === '') {
                    return $this->failForm('/guru/quizzes/create', 'Pertanyaan untuk Soal No. ' . $qNum . ' wajib diisi.', $input);
                }
                $rawOpts = is_array($qData['options'] ?? null) ? $qData['options'] : [];
                $correctIdx = (int) ($qData['correct'] ?? -1);
                $cleanOpts = [];
                $hasCorrect = false;
                foreach ($rawOpts as $oIdx => $oText) {
                    $txt = trim((string) $oText);
                    if ($txt === '') {
                        continue;
                    }
                    $isCorrect = ((int) $oIdx === $correctIdx) ? 1 : 0;
                    if ($isCorrect === 1) {
                        $hasCorrect = true;
                    }
                    $cleanOpts[] = ['text' => $txt, 'is_correct' => $isCorrect];
                }
                if (count($cleanOpts) < 2) {
                    return $this->failForm('/guru/quizzes/create', 'Soal No. ' . $qNum . ' minimal harus memiliki 2 pilihan jawaban.', $input);
                }
                if (!$hasCorrect) {
                    return $this->failForm('/guru/quizzes/create', 'Pilih satu jawaban benar pada pilihan yang terisi untuk Soal No. ' . $qNum . '.', $input);
                }
                $parsedQuestions[] = [
                    'order' => $qNum > 0 ? $qNum : (count($parsedQuestions) + 1),
                    'text' => $qText,
                    'options' => $cleanOpts,
                ];
            }
        }

        $publishNow = $parsedQuestions !== [] && (string) ($request->post('publish_now', '') ?? '') === '1';
        $guruId = (int) Auth::id();
        $ip = $request->ip();
        $record = [
            'module_id' => $moduleId,
            'created_by' => $guruId,
            'title' => $input['title'],
            'description' => $input['description'] !== '' ? $input['description'] : null,
            'passing_score' => (int) $input['passing_score'],
            'time_limit_minutes' => $input['time_limit_minutes'] !== '' ? (int) $input['time_limit_minutes'] : null,
            'is_published' => $publishNow ? 1 : 0,
            'is_demo' => 0,
        ];

        $quizId = Database::transaction(static function () use ($record, $parsedQuestions, $guruId, $ip): int {
            $id = Quiz::create($record);
            foreach ($parsedQuestions as $qItem) {
                $qId = Question::create($id, $qItem['text'], null, $qItem['order'], null);
                foreach ($qItem['options'] as $oOrder => $opt) {
                    Option::create($qId, $opt['text'], $opt['is_correct'], $oOrder + 1);
                }
            }
            AuditLog::record($guruId, 'quiz.created', 'quiz', $id, [
                'title' => $record['title'],
                'module_id' => $record['module_id'],
                'question_count' => count($parsedQuestions),
                'is_published' => $record['is_published'],
            ], $ip);
            return $id;
        });

        $quiz = Quiz::find($quizId);
        $code = (string) ($quiz['access_code'] ?? '-');
        if ($publishNow) {
            Session::flash('success', 'Kuis & ' . count($parsedQuestions) . ' soal berhasil disimpan dan diterbitkan! Kode kuis: ' . $code . '.');
        } else {
            Session::flash('success', 'Kuis dibuat sebagai draft dengan kode ' . $code . '. Tambahkan atau periksa soal lalu terbitkan.');
        }
        return redirect('/guru/quizzes/' . $quizId . '/edit');
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(Request $request, array $params): Response
    {
        $quiz = $this->ownedQuiz((int) ($params['id'] ?? 0));

        return view('guru/quizzes/questions', [
            'title' => 'Edit Kuis & Soal',
            'quiz' => $quiz,
            'questions' => Question::byQuizWithOptions((int) $quiz['id']),
            'modules' => LearningModule::allForDropdown(),
            'canPublish' => Quiz::hasValidQuestions((int) $quiz['id']),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $quiz = $this->ownedQuiz((int) ($params['id'] ?? 0));
        $quizId = (int) $quiz['id'];
        $redirectEdit = '/guru/quizzes/' . $quizId . '/edit';
        $input = $this->extractQuizInput($request);
        $error = $this->validateQuizInput($input);
        if ($error !== null) {
            return $this->failForm($redirectEdit, $error, $input);
        }
        if (LearningModule::find((int) $input['module_id']) === null) {
            return $this->failForm($redirectEdit, 'Materi yang dipilih tidak ditemukan.', $input);
        }

        $record = [
            'module_id' => (int) $input['module_id'],
            'title' => $input['title'],
            'description' => $input['description'] !== '' ? $input['description'] : null,
            'passing_score' => (int) $input['passing_score'],
            'time_limit_minutes' => $input['time_limit_minutes'] !== '' ? (int) $input['time_limit_minutes'] : null,
            'is_published' => (int) $quiz['is_published'],
        ];
        $guruId = (int) Auth::id();
        $ip = $request->ip();
        Database::transaction(static function () use ($quizId, $record, $guruId, $ip): void {
            Quiz::update($quizId, $record);
            AuditLog::record($guruId, 'quiz.updated', 'quiz', $quizId, ['title' => $record['title']], $ip);
        });

        Session::flash('success', 'Pengaturan kuis berhasil diperbarui.');
        return redirect($redirectEdit);
    }

    /**
     * @param array<string, string> $params
     */
    public function togglePublish(Request $request, array $params): Response
    {
        $quiz = $this->ownedQuiz((int) ($params['id'] ?? 0));
        $quizId = (int) $quiz['id'];
        $newStatus = (int) $quiz['is_published'] === 1 ? 0 : 1;
        if ($newStatus === 1 && !Quiz::hasValidQuestions($quizId)) {
            Session::flash('error', 'Kuis belum dapat diterbitkan. Pastikan minimal ada 1 soal valid (2-4 opsi, tepat 1 jawaban benar).');
            return redirect('/guru/quizzes/' . $quizId . '/edit');
        }

        $guruId = (int) Auth::id();
        $ip = $request->ip();
        $action = $newStatus === 1 ? 'quiz.published' : 'quiz.unpublished';
        Database::transaction(static function () use ($quizId, $newStatus, $action, $guruId, $ip): void {
            Quiz::setPublished($quizId, $newStatus);
            AuditLog::record($guruId, $action, 'quiz', $quizId, ['is_published' => $newStatus], $ip);
        });

        Session::flash('success', $newStatus === 1
            ? 'Kuis diterbitkan. Kode kuis: ' . (string) ($quiz['access_code'] ?? '-') . '.'
            : 'Kuis dikembalikan ke status draft.');
        return redirect('/guru/quizzes/' . $quizId . '/edit');
    }

    /**
     * @param array<string, string> $params
     */
    public function storeQuestion(Request $request, array $params): Response
    {
        $quiz = $this->ownedQuiz((int) ($params['id'] ?? 0));
        $quizId = (int) $quiz['id'];
        $redirectEdit = '/guru/quizzes/' . $quizId . '/edit';

        $parsed = $this->validateQuestionPayload($request);
        if (!$parsed['ok']) {
            Session::flash('error', $parsed['error']);
            return redirect($redirectEdit);
        }

        $imagePath = null;
        $file = $request->files['image'] ?? null;
        if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = Upload::storeImage($file, 'questions');
            if (!($upload['ok'] ?? false)) {
                Session::flash('error', (string) ($upload['error'] ?? 'Gambar soal gagal diunggah.'));
                return redirect($redirectEdit);
            }
            $imagePath = (string) $upload['path'];
        }

        $guruId = (int) Auth::id();
        $ip = $request->ip();
        Database::transaction(static function () use ($quizId, $parsed, $imagePath, $guruId, $ip): void {
            $order = $parsed['order_position'] > 0 ? $parsed['order_position'] : Question::nextOrderPosition($quizId);
            $qId = Question::create($quizId, $parsed['question_text'], $parsed['explanation'], $order, $imagePath);
            foreach ($parsed['options'] as $idx => $opt) {
                Option::create($qId, $opt['text'], $opt['is_correct'] ? 1 : 0, $idx + 1);
            }
            AuditLog::record($guruId, 'question.created', 'quiz_question', $qId, ['quiz_id' => $quizId], $ip);
        });

        Session::flash('success', 'Soal baru berhasil ditambahkan.');
        return redirect($redirectEdit);
    }

    /**
     * @param array<string, string> $params
     */
    public function editQuestion(Request $request, array $params): Response
    {
        $question = Question::find((int) ($params['id'] ?? 0));
        if ($question === null) {
            abort(404, 'Soal tidak ditemukan.');
        }
        $quiz = $this->ownedQuiz((int) $question['quiz_id']);

        return view('guru/quizzes/question_form', [
            'title' => 'Edit Soal',
            'quiz' => $quiz,
            'question' => $question,
            'options' => Option::byQuestion((int) $question['id']),
            'isUsed' => Option::isUsedInAttempts((int) $question['id']),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function updateQuestion(Request $request, array $params): Response
    {
        $question = Question::find((int) ($params['id'] ?? 0));
        if ($question === null) {
            abort(404, 'Soal tidak ditemukan.');
        }
        $quiz = $this->ownedQuiz((int) $question['quiz_id']);
        $questionId = (int) $question['id'];
        $redirectForm = '/guru/questions/' . $questionId . '/edit';
        $isUsed = Option::isUsedInAttempts($questionId);

        $parsed = $this->validateQuestionPayload($request, !$isUsed);
        if (!$parsed['ok']) {
            Session::flash('error', $parsed['error']);
            return redirect($redirectForm);
        }

        $imagePath = $question['image_path'] !== null ? (string) $question['image_path'] : null;
        $file = $request->files['image'] ?? null;
        if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = Upload::storeImage($file, 'questions');
            if (!($upload['ok'] ?? false)) {
                Session::flash('error', (string) ($upload['error'] ?? 'Gambar soal gagal diunggah.'));
                return redirect($redirectForm);
            }
            $imagePath = (string) $upload['path'];
        }
        if ((string) $request->post('remove_image', '') === '1') {
            $imagePath = null;
        }

        $guruId = (int) Auth::id();
        $ip = $request->ip();
        Database::transaction(static function () use ($questionId, $question, $parsed, $isUsed, $imagePath, $guruId, $ip): void {
            $order = $parsed['order_position'] > 0 ? $parsed['order_position'] : (int) $question['order_position'];
            Question::update($questionId, $parsed['question_text'], $parsed['explanation'], $order, $imagePath);
            if (!$isUsed) {
                Option::replaceForQuestion($questionId, $parsed['options']);
            }
            AuditLog::record($guruId, 'question.updated', 'quiz_question', $questionId, [
                'quiz_id' => (int) $question['quiz_id'],
                'options_locked' => $isUsed,
            ], $ip);
        });

        Session::flash('success', $isUsed
            ? 'Teks, gambar, dan pembahasan soal diperbarui (opsi jawaban terkunci karena sudah dipakai dalam percobaan).'
            : 'Soal, gambar, dan opsi jawaban berhasil diperbarui.');
        return redirect('/guru/quizzes/' . (int) $question['quiz_id'] . '/edit');
    }

    /**
     * @param array<string, string> $params
     */
    public function deleteQuestion(Request $request, array $params): Response
    {
        $question = Question::find((int) ($params['id'] ?? 0));
        if ($question === null) {
            abort(404, 'Soal tidak ditemukan.');
        }
        $quiz = $this->ownedQuiz((int) $question['quiz_id']);
        $quizId = (int) $quiz['id'];
        if (Question::usageCount((int) $question['id']) > 0) {
            Session::flash('error', 'Soal tidak dapat dihapus karena sudah pernah dijawab oleh pengguna.');
            return redirect('/guru/quizzes/' . $quizId . '/edit');
        }

        $guruId = (int) Auth::id();
        $ip = $request->ip();
        Database::transaction(static function () use ($question, $quizId, $guruId, $ip): void {
            Question::delete((int) $question['id']);
            AuditLog::record($guruId, 'question.deleted', 'quiz_question', (int) $question['id'], ['quiz_id' => $quizId], $ip);
        });

        Session::flash('success', 'Soal berhasil dihapus.');
        return redirect('/guru/quizzes/' . $quizId . '/edit');
    }

    /**
     * Hasil pengerjaan kuis oleh pengguna/guru.
     *
     * @param array<string, string> $params
     */
    public function results(Request $request, array $params): Response
    {
        $quiz = $this->ownedQuiz((int) ($params['id'] ?? 0));
        $stmt = Database::connection()->prepare(
            "SELECT a.id, a.score, a.correct_count, a.total_questions, a.passed, a.submitted_at, u.name AS user_name, u.email AS user_email
             FROM quiz_attempts a
             JOIN users u ON u.id = a.user_id
             WHERE a.quiz_id = ? AND a.status = 'submitted'
             ORDER BY a.submitted_at DESC, a.id DESC LIMIT 200"
        );
        $stmt->execute([(int) $quiz['id']]);

        return view('guru/quizzes/results', [
            'title' => 'Hasil Kuis: ' . (string) $quiz['title'],
            'quiz' => $quiz,
            'attempts' => $stmt->fetchAll(),
        ]);
    }

    /**
     * @return array<string, mixed> quiz yang dibuat guru yang sedang login
     */
    private function ownedQuiz(int $quizId): array
    {
        $quiz = Quiz::find($quizId);
        if ($quiz === null) {
            abort(404, 'Kuis tidak ditemukan.');
        }
        if ((int) $quiz['created_by'] !== (int) Auth::id()) {
            abort(403, 'Anda hanya dapat mengelola kuis milik sendiri.');
        }
        return $quiz;
    }

    /**
     * @return array<string, string>
     */
    private function extractQuizInput(Request $request): array
    {
        return [
            'module_id' => trim((string) $request->post('module_id', '')),
            'title' => trim((string) $request->post('title', '')),
            'description' => trim((string) $request->post('description', '')),
            'passing_score' => trim((string) $request->post('passing_score', '70')),
            'time_limit_minutes' => trim((string) $request->post('time_limit_minutes', '')),
        ];
    }

    /**
     * @param array<string, string> $input
     */
    private function validateQuizInput(array $input): ?string
    {
        $validator = Validator::make($input, [
            'module_id' => 'integer',
            'title' => 'required|min:3|max:150',
            'description' => 'max:255',
            'passing_score' => 'required|integer|min_value:1|max_value:100',
            'time_limit_minutes' => 'integer|min_value:1|max_value:180',
        ], [
            'module_id' => 'Materi terkait',
            'title' => 'Judul kuis',
            'description' => 'Deskripsi',
            'passing_score' => 'Nilai lulus',
            'time_limit_minutes' => 'Batas waktu',
        ]);
        return $validator->fails() ? (string) $validator->first() : null;
    }

    /**
     * @return array{ok: true, question_text: string, explanation: ?string, order_position: int, options: array<int, array{text: string, is_correct: bool}>}|array{ok: false, error: string}
     */
    private function validateQuestionPayload(Request $request, bool $validateOptions = true): array
    {
        $questionText = trim((string) $request->post('question_text', ''));
        $explanation = trim((string) $request->post('explanation', ''));
        $orderRaw = trim((string) $request->post('order_position', '0'));

        if ($questionText === '' || mb_strlen($questionText) < 5) {
            return ['ok' => false, 'error' => 'Pertanyaan minimal 5 karakter.'];
        }
        if (mb_strlen($explanation) > 1000) {
            return ['ok' => false, 'error' => 'Pembahasan maksimal 1000 karakter.'];
        }

        $options = [];
        if ($validateOptions) {
            $rawOptions = $request->post('options', []);
            $correctIndex = trim((string) $request->post('correct_option', ''));
            if (!is_array($rawOptions)) {
                return ['ok' => false, 'error' => 'Format opsi jawaban tidak valid.'];
            }

            foreach ($rawOptions as $idx => $text) {
                $clean = trim((string) $text);
                if ($clean === '') {
                    continue;
                }
                if (mb_strlen($clean) > 255) {
                    return ['ok' => false, 'error' => 'Teks opsi jawaban maksimal 255 karakter.'];
                }
                $options[] = [
                    'text' => $clean,
                    'is_correct' => (string) $idx === $correctIndex,
                ];
            }

            if (count($options) < 2 || count($options) > 4) {
                return ['ok' => false, 'error' => 'Setiap soal wajib memiliki 2 hingga 4 opsi jawaban terisi.'];
            }
            $correctCount = count(array_filter($options, static fn (array $o): bool => $o['is_correct']));
            if ($correctCount !== 1) {
                return ['ok' => false, 'error' => 'Pilih tepat satu jawaban benar dari opsi yang terisi.'];
            }
        }

        return [
            'ok' => true,
            'question_text' => $questionText,
            'explanation' => $explanation !== '' ? $explanation : null,
            'order_position' => ctype_digit($orderRaw) ? (int) $orderRaw : 0,
            'options' => $options,
        ];
    }

    /**
     * @param array<string, string> $input
     */
    private function failForm(string $redirectTo, string $message, array $input): Response
    {
        Session::flash('error', $message);
        Session::put('_old', $input);
        return redirect($redirectTo);
    }
}
