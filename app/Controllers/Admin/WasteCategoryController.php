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
use App\Models\WasteCategory;
use PDOException;

final class WasteCategoryController
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'status' => trim((string) ($request->query['status'] ?? '')),
        ];
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        $pagination = WasteCategory::paginate($filters, $page, self::PER_PAGE);

        return view('admin/waste-categories/index', [
            'title' => 'Kategori Sampah',
            'categories' => $pagination['items'],
            'pagination' => $pagination,
            'filters' => $filters,
            'totalCount' => WasteCategory::countAll(),
            'activeCount' => WasteCategory::countActive(),
        ]);
    }

    public function create(Request $request): Response
    {
        return view('admin/waste-categories/form', [
            'title' => 'Tambah Kategori Sampah',
            'mode' => 'create',
            'category' => null,
            'usageCount' => 0,
            'units' => WasteCategory::UNITS,
        ]);
    }

    public function store(Request $request): Response
    {
        $input = $this->extractInput($request);
        $slug = WasteCategory::slugify($input['name']);
        $input['slug'] = $slug;

        $validator = Validator::make(
            $input,
            [
                'name' => 'required|min:2|max:80|unique:waste_categories,name',
                'slug' => 'required|max:100|unique:waste_categories,slug',
                'description' => 'max:255',
                'unit' => 'required|in:kg,item,liter',
                'eco_points_per_unit' => 'required|numeric|min_value:0|max_value:999999.99',
                'is_active' => 'required|in:0,1',
            ],
            [
                'name' => 'Nama kategori',
                'slug' => 'Slug kategori',
                'description' => 'Deskripsi',
                'unit' => 'Satuan',
                'eco_points_per_unit' => 'Poin per satuan',
                'is_active' => 'Status',
            ]
        );

        if ($validator->fails()) {
            return $this->failForm('/admin/waste-categories/create', (string) $validator->first(), $input);
        }

        $adminId = Auth::id();
        $ip = $request->ip();
        $record = [
            'name' => $input['name'],
            'slug' => $slug,
            'description' => $input['description'] !== '' ? $input['description'] : null,
            'unit' => $input['unit'],
            'eco_points_per_unit' => (float) $input['eco_points_per_unit'],
            'is_active' => (int) $input['is_active'],
        ];

        try {
            Database::transaction(static function () use ($record, $adminId, $ip): int {
                $id = WasteCategory::create($record);
                AuditLog::record($adminId, 'waste_category.created', 'waste_category', $id, [
                    'name' => $record['name'],
                    'slug' => $record['slug'],
                    'unit' => $record['unit'],
                    'eco_points_per_unit' => $record['eco_points_per_unit'],
                    'is_active' => $record['is_active'],
                ], $ip);
                return $id;
            });
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return $this->failForm('/admin/waste-categories/create', 'Nama atau slug kategori sudah terdaftar.', $input);
            }
            throw $e;
        }

        Session::flash('success', 'Kategori sampah "' . $input['name'] . '" berhasil ditambahkan.');
        return redirect('/admin/waste-categories');
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(Request $request, array $params): Response
    {
        $categoryId = (int) ($params['id'] ?? 0);
        $category = WasteCategory::find($categoryId);
        if ($category === null) {
            abort(404, 'Kategori sampah tidak ditemukan.');
        }

        return view('admin/waste-categories/form', [
            'title' => 'Edit Kategori Sampah',
            'mode' => 'edit',
            'category' => $category,
            'usageCount' => WasteCategory::usageCount($categoryId),
            'units' => WasteCategory::UNITS,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $categoryId = (int) ($params['id'] ?? 0);
        $category = WasteCategory::find($categoryId);
        if ($category === null) {
            abort(404, 'Kategori sampah tidak ditemukan.');
        }

        $redirectEdit = '/admin/waste-categories/' . $categoryId . '/edit';
        $input = $this->extractInput($request);
        $slug = WasteCategory::slugify($input['name']);
        $input['slug'] = $slug;

        $validator = Validator::make(
            $input,
            [
                'name' => 'required|min:2|max:80|unique:waste_categories,name,' . $categoryId,
                'slug' => 'required|max:100|unique:waste_categories,slug,' . $categoryId,
                'description' => 'max:255',
                'unit' => 'required|in:kg,item,liter',
                'eco_points_per_unit' => 'required|numeric|min_value:0|max_value:999999.99',
                'is_active' => 'required|in:0,1',
            ],
            [
                'name' => 'Nama kategori',
                'slug' => 'Slug kategori',
                'description' => 'Deskripsi',
                'unit' => 'Satuan',
                'eco_points_per_unit' => 'Poin per satuan',
                'is_active' => 'Status',
            ]
        );

        if ($validator->fails()) {
            return $this->failForm($redirectEdit, (string) $validator->first(), $input);
        }

        $adminId = Auth::id();
        $ip = $request->ip();
        $record = [
            'name' => $input['name'],
            'slug' => $slug,
            'description' => $input['description'] !== '' ? $input['description'] : null,
            'unit' => $input['unit'],
            'eco_points_per_unit' => (float) $input['eco_points_per_unit'],
            'is_active' => (int) $input['is_active'],
        ];

        try {
            Database::transaction(static function () use ($categoryId, $category, $record, $adminId, $ip): void {
                WasteCategory::update($categoryId, $record);
                AuditLog::record($adminId, 'waste_category.updated', 'waste_category', $categoryId, [
                    'before' => [
                        'name' => $category['name'],
                        'unit' => $category['unit'],
                        'eco_points_per_unit' => $category['eco_points_per_unit'],
                        'is_active' => (int) $category['is_active'],
                    ],
                    'after' => [
                        'name' => $record['name'],
                        'unit' => $record['unit'],
                        'eco_points_per_unit' => $record['eco_points_per_unit'],
                        'is_active' => $record['is_active'],
                    ],
                ], $ip);
            });
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return $this->failForm($redirectEdit, 'Nama atau slug kategori sudah terdaftar.', $input);
            }
            throw $e;
        }

        Session::flash('success', 'Kategori sampah "' . $input['name'] . '" berhasil diperbarui.');
        return redirect('/admin/waste-categories');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggle(Request $request, array $params): Response
    {
        $categoryId = (int) ($params['id'] ?? 0);
        $category = WasteCategory::find($categoryId);
        if ($category === null) {
            abort(404, 'Kategori sampah tidak ditemukan.');
        }

        $newActive = (int) $category['is_active'] === 1 ? 0 : 1;
        $action = $newActive === 1 ? 'waste_category.activated' : 'waste_category.deactivated';
        $adminId = Auth::id();
        $ip = $request->ip();

        Database::transaction(static function () use ($categoryId, $newActive, $action, $adminId, $ip): void {
            WasteCategory::setActive($categoryId, $newActive);
            AuditLog::record($adminId, $action, 'waste_category', $categoryId, ['is_active' => $newActive], $ip);
        });

        Session::flash(
            'success',
            $newActive === 1
                ? 'Kategori "' . $category['name'] . '" diaktifkan.'
                : 'Kategori "' . $category['name'] . '" dinonaktifkan.'
        );
        return redirect('/admin/waste-categories');
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): Response
    {
        $categoryId = (int) ($params['id'] ?? 0);
        $category = WasteCategory::find($categoryId);
        if ($category === null) {
            abort(404, 'Kategori sampah tidak ditemukan.');
        }

        $usageCount = WasteCategory::usageCount($categoryId);
        if ($usageCount > 0) {
            Session::flash(
                'error',
                'Kategori "' . $category['name'] . '" tidak dapat dihapus karena sedang digunakan pada ' . $usageCount . ' data setoran. Nonaktifkan kategori sebagai gantinya.'
            );
            return redirect('/admin/waste-categories');
        }

        $deleted = WasteCategory::deleteIfUnused($categoryId);
        if (!$deleted) {
            Session::flash(
                'error',
                'Kategori "' . $category['name'] . '" tidak dapat dihapus karena masih terhubung dengan data lain.'
            );
            return redirect('/admin/waste-categories');
        }

        $adminId = Auth::id();
        AuditLog::record($adminId, 'waste_category.deleted', 'waste_category', $categoryId, [
            'name' => $category['name'],
            'slug' => $category['slug'],
        ], $request->ip());

        Session::flash('success', 'Kategori "' . $category['name'] . '" berhasil dihapus.');
        return redirect('/admin/waste-categories');
    }

    /**
     * @return array<string, string>
     */
    private function extractInput(Request $request): array
    {
        return [
            'name' => trim((string) $request->post('name', '')),
            'description' => trim((string) $request->post('description', '')),
            'unit' => trim((string) $request->post('unit', 'kg')),
            'eco_points_per_unit' => trim((string) $request->post('eco_points_per_unit', '0')),
            'is_active' => trim((string) $request->post('is_active', '1')),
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
