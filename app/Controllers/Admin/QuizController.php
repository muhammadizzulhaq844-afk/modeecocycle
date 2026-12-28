<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\Validator;
use App\Models\AuditLog;
use App\Models\LearningModule;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;

final class QuizController
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'status' => trim((string) ($request->query['status'] ?? '')),
            'module_id' => trim((string) ($request->query['module_id'] ?? '')),
        ];
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        $pagination = Quiz::paginateAdmin($filters, $page, self::PER_PAGE);

        return view('admin/quizzes/index', [
            'title' => 'Kelola Kuis',
            'quizzes' => $pagination['items'],
            'pagination' => $pagination,
            'filters' => $filters,
            'modules' => LearningModule::allForDropdown(),
        ]);
    }

    public function create(Request $request): Response
    {
        $preselectedModule = trim((string) ($request->query['module_id'] ?? ''));

        return view('admin/quizzes/form', [
            'title' => 'Tambah Kuis',
            'mode' => 'create',
            'quiz' => null,
            'modules' => LearningModule::allForDropdown(),
            'preselectedModule' => $preselectedModule,
        ]);
    }

    public function store(Request $request): Response
    {
        $input = $this->extractQuizInput($request);
        $validator = Validator::make(
            $input,
            [
                'module_id' => 'required|integer',
                'title' => 'required|min:3|max:150',
                'description' => 'max:255',
                'passing_score' => 'required|integer|min_value:1|max_value:100',
                'time_limit_minutes' => 'integer|min_value:1|max_value:180',
            ],
            [
                'module_id' => 'Materi terkait',
                'title' => 'Judul kuis',
                'description' => 'Deskripsi',
                'passing_score' => 'Nilai lulus',
                'time_limit_minutes' => 'Batas waktu',
            ]
        );

        if ($validator->fails()) {
            return $this->failForm('/admin/quizzes/create', (string) $validator->first(), $input);
        }

        if (LearningModule::find((int) $input['module_id']) === null) {
            return $this->failForm('/admin/quizzes/create', 'Materi yang dipilih tidak ditemukan.', $input);
        }

        $adminId = (int) Auth::id();
        $ip = $request->ip();
        $record = [
            'module_id' => (int) $input['module_id'],
            'created_by' => $adminId,
            'title' => $input['title'],
            'description' => $input['description'] !== '' ? $input['description'] : null,
            'passing_score' => (int) $input['passing_score'],
            'time_limit_minutes' => $input['time_limit_minutes'] !== '' ? (int) $input['time_limit_minutes'] : null,
            'is_published' => 0, // Selalu mulai sebagai draft sampai soal ditambahkan.
            'is_demo' => 0,
        ];

        $quizId = Database::transaction(static function () use ($record, $adminId, $ip): int {
            $id = Quiz::create($record);
            AuditLog::record($adminId, 'quiz.created', 'quiz', $id, [
                'title' => $record['title'],
                'module_id' => $record['module_id'],
            ], $ip);
            return $id;
        });

        Session::flash('success', 'Kuis dibuat sebagai draft. Tambahkan soal lalu terbitkan.');
        return redirect('/admin/quizzes/' . $quizId . '/edit');
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(Request $request, array $params): Response
    {
        $quizId = (int) ($params['id'] ?? 0);
        $quiz = Quiz::find($quizId);
        if ($quiz === null) {
            abort(404, 'Kuis tidak ditemukan.');
        }

        return view('admin/quizzes/questions', [
            'title' => 'Edit Kuis & Soal',
            'quiz' => $quiz,
            'questions' => Question::byQuizWithOptions($quizId),
            'modules' => LearningModule::allForDropdown(),
            'canPublish' => Quiz::hasValidQuestions($quizId),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $quizId = (int) ($params['id'] ?? 0);
        $quiz = Quiz::find($quizId);
        if ($quiz === null) {
            abort(404, 'Kuis tidak ditemukan.');
        }

        $redirectEdit = '/admin/quizzes/' . $quizId . '/edit';
        $input = $this->extractQuizInput($request);
        $validator = Validator::make(
            $input,
            [
                'module_id' => 'required|integer',
                'title' => 'required|min:3|max:150',
                'description' => 'max:255',
                'passing_score' => 'required|integer|min_value:1|max_value:100',
                'time_limit_minutes' => 'integer|min_value:1|max_value:180',
            ],
            [
                'module_id' => 'Materi terkait',
                'title' => 'Judul kuis',
                'description' => 'Deskripsi',
                'passing_score' => 'Nilai lulus',
                'time_limit_minutes' => 'Batas waktu',
            ]
        );

        if ($validator->fails()) {
            return $this->failForm($redirectEdit, (string) $validator->first(), $input);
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

        $adminId = (int) Auth::id();
        $ip = $request->ip();
        Database::transaction(static function () use ($quizId, $record, $adminId, $ip): void {
            Quiz::update($quizId, $record);
            AuditLog::record($adminId, 'quiz.updated', 'quiz', $quizId, ['title' => $record['title']], $ip);
        });

        Session::flash('success', 'Pengaturan kuis berhasil diperbarui.');
        return redirect($redirectEdit);
    }

    /**
     * @param array<string, string> $params
     */
    public function togglePublish(Request $request, array $params): Response
    {
        $quizId = (int) ($params['id'] ?? 0);
        $quiz = Quiz::find($quizId);
        if ($quiz === null) {
            abort(404, 'Kuis tidak ditemukan.');
        }

        $newStatus = (int) $quiz['is_published'] === 1 ? 0 : 1;
        if ($newStatus === 1 && !Quiz::hasValidQuestions($quizId)) {
            Session::flash('error', 'Kuis belum dapat diterbitkan. Pastikan minimal ada 1 soal valid (2–4 opsi, tepat 1 jawaban benar).');
            return redirect('/admin/quizzes/' . $quizId . '/edit');
        }

        $action = $newStatus === 1 ? 'quiz.published' : 'quiz.unpublished';
        $adminId = (int) Auth::id();
        $ip = $request->ip();
        Database::transaction(static function () use ($quizId, $newStatus, $action, $adminId, $ip): void {
            Quiz::setPublished($quizId, $newStatus);
            AuditLog::record($adminId, $action, 'quiz', $quizId, ['is_published' => $newStatus], $ip);
        });

        Session::flash(
            'success',
            $newStatus === 1 ? 'Kuis berhasil diterbitkan.' : 'Kuis dikembalikan ke status draft.'
        );
        return redirect('/admin/quizzes/' . $quizId . '/edit');
    }

    /**
     * @param array<string, string> $params
     */
    public function storeQuestion(Request $request, array $params): Response
    {
        $quizId = (int) ($params['id'] ?? 0);
        $quiz = Quiz::find($quizId);
        if ($quiz === null) {
            abort(404, 'Kuis tidak ditemukan.');
        }

        $redirectEdit = '/admin/quizzes/' . $quizId . '/edit';
        $parsed = $this->validateQuestionPayload($request);
        if (!$parsed['ok']) {
            Session::flash('error', $parsed['error']);
            return redirect($redirectEdit);
        }

        $adminId = (int) Auth::id();
        $ip = $request->ip();
        Database::transaction(static function () use ($quizId, $parsed, $adminId, $ip): void {
            $order = $parsed['order_position'] > 0 ? $parsed['order_position'] : Question::nextOrderPosition($quizId);
            $qId = Question::create($quizId, $parsed['question_text'], $parsed['explanation'], $order);
            foreach ($parsed['options'] as $idx => $opt) {
                Option::create($qId, $opt['text'], $opt['is_correct'] ? 1 : 0, $idx + 1);
            }
            AuditLog::record($adminId, 'question.created', 'quiz_question', $qId, ['quiz_id' => $quizId], $ip);
        });

        Session::flash('success', 'Soal baru berhasil ditambahkan.');
        return redirect($redirectEdit);
    }

    /**
     * @param array<string, string> $params
     */
    public function editQuestion(Request $request, array $params): Response
    {
        $questionId = (int) ($params['id'] ?? 0);
        $question = Question::find($questionId);
        if ($question === null) {
            abort(404, 'Soal tidak ditemukan.');
        }

        $quiz = Quiz::find((int) $question['quiz_id']);
        if ($quiz === null) {
            abort(404, 'Kuis tidak ditemukan.');
        }

        return view('admin/quizzes/question_form', [
            'title' => 'Edit Soal',
            'quiz' => $quiz,
            'question' => $question,
            'options' => Option::byQuestion($questionId),
            'isUsed' => Option::isUsedInAttempts($questionId),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function updateQuestion(Request $request, array $params): Response
    {
        $questionId = (int) ($params['id'] ?? 0);
        $question = Question::find($questionId);
        if ($question === null) {
            abort(404, 'Soal tidak ditemukan.');
        }

        $redirectForm = '/admin/questions/' . $questionId . '/edit';
        $isUsed = Option::isUsedInAttempts($questionId);
        $parsed = $this->validateQuestionPayload($request, !$isUsed);
        if (!$parsed['ok']) {
            Session::flash('error', $parsed['error']);
            return redirect($redirectForm);
        }

        $adminId = (int) Auth::id();
        $ip = $request->ip();
        Database::transaction(static function () use ($questionId, $question, $parsed, $isUsed, $adminId, $ip): void {
            $order = $parsed['order_position'] > 0 ? $parsed['order_position'] : (int) $question['order_position'];
            Question::update($questionId, $parsed['question_text'], $parsed['explanation'], $order);
            if (!$isUsed) {
                Option::replaceForQuestion($questionId, $parsed['options']);
            }
            AuditLog::record($adminId, 'question.updated', 'quiz_question', $questionId, [
                'quiz_id' => (int) $question['quiz_id'],
                'options_locked' => $isUsed,
            ], $ip);
        });

        Session::flash('success', $isUsed
            ? 'Teks dan pembahasan soal diperbarui (opsi jawaban terkunci karena sudah dipakai dalam percobaan).'
            : 'Soal dan opsi jawaban berhasil diperbarui.');
        return redirect('/admin/quizzes/' . (int) $question['quiz_id'] . '/edit');
    }

    /**
     * @param array<string, string> $params
     */
    public function deleteQuestion(Request $request, array $params): Response
    {
        $questionId = (int) ($params['id'] ?? 0);
        $question = Question::find($questionId);
        if ($question === null) {
            abort(404, 'Soal tidak ditemukan.');
        }

        $quizId = (int) $question['quiz_id'];
        if (Question::usageCount($questionId) > 0) {
            Session::flash('error', 'Soal tidak dapat dihapus karena sudah pernah dijawab oleh pengguna.');
            return redirect('/admin/quizzes/' . $quizId . '/edit');
        }

        Database::transaction(static function () use ($questionId, $quizId, $request): void {
            Question::delete($questionId);
            AuditLog::record((int) Auth::id(), 'question.deleted', 'quiz_question', $questionId, ['quiz_id' => $quizId], $request->ip());
        });

        Session::flash('success', 'Soal berhasil dihapus.');
        return redirect('/admin/quizzes/' . $quizId . '/edit');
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
