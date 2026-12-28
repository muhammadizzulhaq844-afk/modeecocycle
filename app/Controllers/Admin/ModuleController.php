<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\HtmlSanitizer;
use App\Helpers\Upload;
use App\Helpers\Validator;
use App\Models\AuditLog;
use App\Models\LearningModule;
use PDOException;

final class ModuleController
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'category' => trim((string) ($request->query['category'] ?? '')),
            'status' => trim((string) ($request->query['status'] ?? '')),
        ];
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        $pagination = LearningModule::paginateAdmin($filters, $page, self::PER_PAGE);

        return view('admin/modules/index', [
            'title' => 'Kelola Materi Edukasi',
            'modules' => $pagination['items'],
            'pagination' => $pagination,
            'filters' => $filters,
            'summary' => LearningModule::adminSummary(),
            'categoryOptions' => LearningModule::DEFAULT_CATEGORIES,
        ]);
    }

    public function create(Request $request): Response
    {
        return view('admin/modules/form', [
            'title' => 'Tambah Materi Edukasi',
            'mode' => 'create',
            'module' => null,
            'categoryOptions' => LearningModule::DEFAULT_CATEGORIES,
            'defaultIllustrations' => self::defaultIllustrations(),
        ]);
    }

    public function store(Request $request): Response
    {
        $input = $this->extractInput($request);
        $slug = LearningModule::slugify($input['title']);
        $input['slug'] = $slug;

        $validator = Validator::make(
            $input,
            [
                'title' => 'required|min:3|max:150',
                'slug' => 'required|max:180|unique:learning_modules,slug',
                'category' => 'required|min:2|max:60',
                'summary' => 'required|min:10|max:255',
                'content' => 'required|min:20',
                'estimated_minutes' => 'integer|min_value:1|max_value:300',
                'order_position' => 'integer|min_value:0|max_value:9999',
                'is_published' => 'required|in:0,1',
            ],
            [
                'title' => 'Judul materi',
                'slug' => 'Slug materi',
                'category' => 'Kategori',
                'summary' => 'Ringkasan',
                'content' => 'Isi materi',
                'estimated_minutes' => 'Estimasi menit',
                'order_position' => 'Urutan tampil',
                'is_published' => 'Status publikasi',
            ]
        );

        if ($validator->fails()) {
            return $this->failForm('/admin/materials/create', (string) $validator->first(), $input);
        }

        $coverPath = $this->resolveCoverImage($request, $input['cover_preset'], null);
        if (!$coverPath['ok']) {
            return $this->failForm('/admin/materials/create', $coverPath['error'], $input);
        }

        $cleanContent = HtmlSanitizer::clean($input['content']);
        if ($cleanContent === '') {
            return $this->failForm('/admin/materials/create', 'Isi materi tidak boleh kosong setelah sanitasi.', $input);
        }

        $adminId = (int) Auth::id();
        $ip = $request->ip();
        $record = [
            'created_by' => $adminId,
            'title' => $input['title'],
            'slug' => $slug,
            'category' => $input['category'],
            'summary' => $input['summary'],
            'content' => $cleanContent,
            'estimated_minutes' => $input['estimated_minutes'] !== '' ? (int) $input['estimated_minutes'] : null,
            'cover_image' => $coverPath['path'],
            'order_position' => $input['order_position'] !== '' ? (int) $input['order_position'] : 0,
            'is_published' => (int) $input['is_published'],
            'is_demo' => 0,
        ];

        try {
            $id = Database::transaction(static function () use ($record, $adminId, $ip): int {
                $newId = LearningModule::create($record);
                AuditLog::record($adminId, 'module.created', 'learning_module', $newId, [
                    'title' => $record['title'],
                    'category' => $record['category'],
                    'is_published' => $record['is_published'],
                ], $ip);
                return $newId;
            });
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return $this->failForm('/admin/materials/create', 'Judul/slug materi sudah terdaftar.', $input);
            }
            throw $e;
        }

        Session::flash('success', 'Materi "' . $input['title'] . '" berhasil disimpan.');
        return redirect('/admin/materials/' . $id . '/edit');
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $module = LearningModule::find($id);
        if ($module === null) {
            abort(404, 'Materi tidak ditemukan.');
        }

        return view('admin/modules/form', [
            'title' => 'Edit Materi Edukasi',
            'mode' => 'edit',
            'module' => $module,
            'categoryOptions' => LearningModule::DEFAULT_CATEGORIES,
            'defaultIllustrations' => self::defaultIllustrations(),
            'quizCount' => LearningModule::quizCount($id),
            'progressCount' => LearningModule::progressCount($id),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $module = LearningModule::find($id);
        if ($module === null) {
            abort(404, 'Materi tidak ditemukan.');
        }

        $redirectEdit = '/admin/materials/' . $id . '/edit';
        $input = $this->extractInput($request);
        $slug = LearningModule::slugify($input['title']);
        $input['slug'] = $slug;

        $validator = Validator::make(
            $input,
            [
                'title' => 'required|min:3|max:150',
                'slug' => 'required|max:180|unique:learning_modules,slug,' . $id,
                'category' => 'required|min:2|max:60',
                'summary' => 'required|min:10|max:255',
                'content' => 'required|min:20',
                'estimated_minutes' => 'integer|min_value:1|max_value:300',
                'order_position' => 'integer|min_value:0|max_value:9999',
                'is_published' => 'required|in:0,1',
            ],
            [
                'title' => 'Judul materi',
                'slug' => 'Slug materi',
                'category' => 'Kategori',
                'summary' => 'Ringkasan',
                'content' => 'Isi materi',
                'estimated_minutes' => 'Estimasi menit',
                'order_position' => 'Urutan tampil',
                'is_published' => 'Status publikasi',
            ]
        );

        if ($validator->fails()) {
            return $this->failForm($redirectEdit, (string) $validator->first(), $input);
        }

        $coverPath = $this->resolveCoverImage($request, $input['cover_preset'], $module['cover_image'] ?? null);
        if (!$coverPath['ok']) {
            return $this->failForm($redirectEdit, $coverPath['error'], $input);
        }

        $cleanContent = HtmlSanitizer::clean($input['content']);
        if ($cleanContent === '') {
            return $this->failForm($redirectEdit, 'Isi materi tidak boleh kosong setelah sanitasi.', $input);
        }

        $adminId = (int) Auth::id();
        $ip = $request->ip();
        $record = [
            'title' => $input['title'],
            'slug' => $slug,
            'category' => $input['category'],
            'summary' => $input['summary'],
            'content' => $cleanContent,
            'estimated_minutes' => $input['estimated_minutes'] !== '' ? (int) $input['estimated_minutes'] : null,
            'cover_image' => $coverPath['path'],
            'order_position' => $input['order_position'] !== '' ? (int) $input['order_position'] : 0,
            'is_published' => (int) $input['is_published'],
        ];

        try {
            Database::transaction(static function () use ($id, $record, $adminId, $ip): void {
                LearningModule::update($id, $record);
                AuditLog::record($adminId, 'module.updated', 'learning_module', $id, [
                    'title' => $record['title'],
                    'category' => $record['category'],
                    'is_published' => $record['is_published'],
                ], $ip);
            });
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return $this->failForm($redirectEdit, 'Judul/slug materi sudah digunakan materi lain.', $input);
            }
            throw $e;
        }

        Session::flash('success', 'Materi "' . $input['title'] . '" berhasil diperbarui.');
        return redirect($redirectEdit);
    }

    /**
     * @param array<string, string> $params
     */
    public function togglePublish(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $module = LearningModule::find($id);
        if ($module === null) {
            abort(404, 'Materi tidak ditemukan.');
        }

        $newStatus = (int) $module['is_published'] === 1 ? 0 : 1;
        $action = $newStatus === 1 ? 'module.published' : 'module.unpublished';
        $adminId = (int) Auth::id();
        $ip = $request->ip();

        Database::transaction(static function () use ($id, $newStatus, $action, $adminId, $ip): void {
            LearningModule::setPublished($id, $newStatus);
            AuditLog::record($adminId, $action, 'learning_module', $id, ['is_published' => $newStatus], $ip);
        });

        Session::flash(
            'success',
            $newStatus === 1
                ? 'Materi "' . $module['title'] . '" berhasil diterbitkan.'
                : 'Materi "' . $module['title'] . '" dikembalikan ke draft.'
        );
        return redirect('/admin/materials');
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $module = LearningModule::find($id);
        if ($module === null) {
            abort(404, 'Materi tidak ditemukan.');
        }

        if (LearningModule::quizCount($id) > 0 || LearningModule::progressCount($id) > 0) {
            Session::flash(
                'error',
                'Materi "' . $module['title'] . '" tidak dapat dihapus karena sudah memiliki kuis atau riwayat belajar. Ubah ke status Draft sebagai gantinya.'
            );
            return redirect('/admin/materials');
        }

        if (!LearningModule::deleteIfUnused($id)) {
            Session::flash('error', 'Materi tidak dapat dihapus karena masih digunakan.');
            return redirect('/admin/materials');
        }

        AuditLog::record((int) Auth::id(), 'module.deleted', 'learning_module', $id, [
            'title' => $module['title'],
        ], $request->ip());

        Session::flash('success', 'Materi "' . $module['title'] . '" berhasil dihapus.');
        return redirect('/admin/materials');
    }

    /**
     * @return array<string, string>
     */
    private function extractInput(Request $request): array
    {
        return [
            'title' => trim((string) $request->post('title', '')),
            'category' => trim((string) $request->post('category', '')),
            'summary' => trim((string) $request->post('summary', '')),
            'content' => (string) $request->post('content', ''),
            'estimated_minutes' => trim((string) $request->post('estimated_minutes', '')),
            'order_position' => trim((string) $request->post('order_position', '0')),
            'is_published' => trim((string) $request->post('is_published', '0')),
            'cover_preset' => trim((string) $request->post('cover_preset', '')),
        ];
    }

    /**
     * @return array{ok: true, path: ?string}|array{ok: false, error: string}
     */
    private function resolveCoverImage(Request $request, string $preset, ?string $currentPath): array
    {
        $file = $request->files['cover_image'] ?? null;
        if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            return Upload::storeImage($file, 'modules');
        }

        $presets = self::defaultIllustrations();
        if ($preset !== '' && array_key_exists($preset, $presets)) {
            return ['ok' => true, 'path' => $preset];
        }

        return ['ok' => true, 'path' => $currentPath];
    }

    /**
     * @return array<string, string>
     */
    private static function defaultIllustrations(): array
    {
        return [
            '/assets/img/modules/organik.svg' => 'Ilustrasi Organik',
            '/assets/img/modules/plastik.svg' => 'Ilustrasi Plastik',
            '/assets/img/modules/kertas.svg' => 'Ilustrasi Kertas',
            '/assets/img/modules/logam.svg' => 'Ilustrasi Logam',
            '/assets/img/modules/kaca.svg' => 'Ilustrasi Kaca',
            '/assets/img/modules/b3.svg' => 'Ilustrasi B3',
            '/assets/img/modules/3r.svg' => 'Ilustrasi 3R',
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
