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
use App\Models\WasteBank;
use App\Models\WasteBankCategory;

/**
 * Manajemen bank sampah dan kategori yang diterima (Admin, Tahap 4).
 */
final class WasteBankController
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'status' => trim((string) ($request->query['status'] ?? '')),
        ];
        if (!in_array($filters['status'], ['', 'active', 'inactive'], true)) {
            $filters['status'] = '';
        }
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        $pagination = WasteBank::paginate($filters, $page, self::PER_PAGE);

        return view('admin/waste-banks/index', [
            'title' => 'Bank Sampah',
            'banks' => $pagination['items'],
            'pagination' => $pagination,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): Response
    {
        return view('admin/waste-banks/form', [
            'title' => 'Tambah Bank Sampah',
            'mode' => 'create',
            'bank' => [],
            'bankModel' => WasteBank::class,
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validatedInput($request);
        if (is_string($data)) {
            Session::flash('error', $data);
            Session::put('_old', $this->rawInput($request));
            return redirect('/admin/waste-banks/create');
        }

        if (WasteBank::nameExists($data['name'])) {
            Session::flash('error', 'Nama bank sampah sudah dipakai.');
            Session::put('_old', $this->rawInput($request));
            return redirect('/admin/waste-banks/create');
        }
        $data['slug'] = $this->uniqueSlug(WasteBank::slugify($data['name']));

        $id = WasteBank::create($data);
        AuditLog::record((int) Auth::id(), 'waste_bank.created', 'waste_bank', $id, [
            'name' => $data['name'],
            'is_active' => $data['is_active'],
        ], $request->ip());

        Session::flash('success', 'Bank sampah "' . $data['name'] . '" berhasil ditambahkan.');
        return redirect('/admin/waste-banks');
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(Request $request, array $params): Response
    {
        $bank = WasteBank::find((int) ($params['id'] ?? 0));
        if ($bank === null) {
            abort(404, 'Bank sampah tidak ditemukan.');
        }

        return view('admin/waste-banks/form', [
            'title' => 'Edit Bank Sampah',
            'mode' => 'edit',
            'bank' => $bank,
            'bankModel' => WasteBank::class,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $bank = WasteBank::find($id);
        if ($bank === null) {
            abort(404, 'Bank sampah tidak ditemukan.');
        }

        $data = $this->validatedInput($request);
        if (is_string($data)) {
            Session::flash('error', $data);
            Session::put('_old', $this->rawInput($request));
            return redirect('/admin/waste-banks/' . $id . '/edit');
        }

        if (WasteBank::nameExists($data['name'], $id)) {
            Session::flash('error', 'Nama bank sampah sudah dipakai.');
            Session::put('_old', $this->rawInput($request));
            return redirect('/admin/waste-banks/' . $id . '/edit');
        }

        $data['slug'] = (string) $bank['slug'];
        if ($data['name'] !== (string) $bank['name']) {
            $data['slug'] = $this->uniqueSlug(WasteBank::slugify($data['name']), $id);
        }

        WasteBank::update($id, $data);
        AuditLog::record((int) Auth::id(), 'waste_bank.updated', 'waste_bank', $id, [
            'name' => $data['name'],
            'is_active' => $data['is_active'],
        ], $request->ip());

        Session::flash('success', 'Data bank sampah "' . $data['name'] . '" diperbarui.');
        return redirect('/admin/waste-banks');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggle(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $bank = WasteBank::find($id);
        if ($bank === null) {
            abort(404, 'Bank sampah tidak ditemukan.');
        }

        $newStatus = (int) $bank['is_active'] === 1 ? 0 : 1;
        WasteBank::setActive($id, $newStatus);
        AuditLog::record((int) Auth::id(), 'waste_bank.toggled', 'waste_bank', $id, [
            'is_active' => $newStatus,
        ], $request->ip());

        Session::flash('success', 'Bank sampah "' . $bank['name'] . '" kini ' . ($newStatus === 1 ? 'aktif' : 'nonaktif') . '.');
        return redirect('/admin/waste-banks');
    }

    /**
     * @param array<string, string> $params
     */
    public function categories(Request $request, array $params): Response
    {
        $bank = WasteBank::find((int) ($params['id'] ?? 0));
        if ($bank === null) {
            abort(404, 'Bank sampah tidak ditemukan.');
        }

        return view('admin/waste-banks/categories', [
            'title' => 'Kategori Bank Sampah',
            'bank' => $bank,
            'categories' => WasteBankCategory::allForBankAdmin((int) $bank['id']),
        ]);
    }

    /**
     * Simpan kategori yang diterima bank beserta tarif poin per satuan.
     *
     * @param array<string, string> $params
     */
    public function updateCategories(Request $request, array $params): Response
    {
        $bankId = (int) ($params['id'] ?? 0);
        $bank = WasteBank::find($bankId);
        if ($bank === null) {
            abort(404, 'Bank sampah tidak ditemukan.');
        }

        $posted = $request->post('categories', []);
        if (!is_array($posted)) {
            Session::flash('error', 'Data kategori tidak valid.');
            return redirect('/admin/waste-banks/' . $bankId . '/categories');
        }

        $rows = [];
        $errors = [];
        foreach (WasteBankCategory::allForBankAdmin($bankId) as $category) {
            $categoryId = (int) $category['category_id'];
            $row = $posted[$categoryId] ?? $posted[(string) $categoryId] ?? null;
            if (!is_array($row)) {
                $rows[$categoryId] = [
                    'is_active' => $category['mapping_id'] !== null && (int) $category['bank_is_active'] === 1 ? 1 : 0,
                    'rate' => (float) ($category['bank_points'] ?? $category['default_points']),
                    'has_mapping' => $category['mapping_id'] !== null,
                ];
                continue;
            }

            $isActive = (string) ($row['is_active'] ?? '0') === '1' ? 1 : 0;
            $rawRate = trim((string) ($row['eco_points_per_unit'] ?? ''));
            if ($rawRate === '' || !is_numeric($rawRate)) {
                $errors[] = 'Tarif poin untuk "' . $category['name'] . '" harus berupa angka.';
                continue;
            }
            $rate = round((float) $rawRate, 2);
            if ($rate < 0 || $rate > 100000) {
                $errors[] = 'Tarif poin untuk "' . $category['name'] . '" harus 0 sampai 100000.';
                continue;
            }

            $rows[$categoryId] = [
                'is_active' => $isActive,
                'rate' => $rate,
                'has_mapping' => $category['mapping_id'] !== null,
            ];
        }

        if ($errors !== []) {
            Session::flash('error', implode(' ', array_slice($errors, 0, 3)));
            return redirect('/admin/waste-banks/' . $bankId . '/categories');
        }

        $saved = 0;
        Database::transaction(static function () use ($bankId, $rows, &$saved): void {
            foreach ($rows as $categoryId => $row) {
                // Kategori yang belum terpasang dan tidak dipilih tidak perlu disimpan.
                if (!$row['has_mapping'] && $row['is_active'] === 0) {
                    continue;
                }
                WasteBankCategory::upsert($bankId, (int) $categoryId, $row['rate'], (int) $row['is_active']);
                $saved++;
            }
        });

        AuditLog::record((int) Auth::id(), 'waste_bank.categories_updated', 'waste_bank', $bankId, [
            'saved_rows' => $saved,
        ], $request->ip());

        Session::flash('success', 'Kategori dan tarif poin ' . $bank['name'] . ' berhasil disimpan.');
        return redirect('/admin/waste-banks/' . $bankId . '/categories');
    }

    /**
     * @return array{name: string, address: string, city: ?string, phone: ?string, operating_hours: ?string, description: ?string, is_active: int}|string
     */
    private function validatedInput(Request $request): array|string
    {
        $input = [
            'name' => trim((string) $request->post('name', '')),
            'address' => trim((string) $request->post('address', '')),
            'city' => trim((string) $request->post('city', '')),
            'phone' => trim((string) $request->post('phone', '')),
            'operating_hours' => trim((string) $request->post('operating_hours', '')),
            'description' => trim((string) $request->post('description', '')),
            'is_active' => trim((string) $request->post('is_active', '1')),
        ];

        $validator = Validator::make($input, [
            'name' => 'required|min:3|max:120',
            'address' => 'required|min:5|max:255',
            'city' => 'max:100',
            'phone' => 'max:30',
            'operating_hours' => 'max:120',
            'description' => 'max:255',
            'is_active' => 'required|in:0,1',
        ], [
            'name' => 'Nama bank sampah',
            'address' => 'Alamat',
            'city' => 'Kota',
            'phone' => 'Telepon',
            'operating_hours' => 'Jam operasional',
            'description' => 'Deskripsi',
            'is_active' => 'Status',
        ]);

        if ($validator->fails()) {
            return (string) $validator->first();
        }

        return [
            'name' => $input['name'],
            'address' => $input['address'],
            'city' => $input['city'] !== '' ? $input['city'] : null,
            'phone' => $input['phone'] !== '' ? $input['phone'] : null,
            'operating_hours' => $input['operating_hours'] !== '' ? $input['operating_hours'] : null,
            'description' => $input['description'] !== '' ? $input['description'] : null,
            'is_active' => $input['is_active'] === '1' ? 1 : 0,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function rawInput(Request $request): array
    {
        $raw = [];
        foreach (['name', 'address', 'city', 'phone', 'operating_hours', 'description', 'is_active'] as $key) {
            $raw[$key] = trim((string) $request->post($key, ''));
        }
        return $raw;
    }

    private function uniqueSlug(string $base, ?int $exceptId = null): string
    {
        $slug = $base;
        $counter = 2;
        while (WasteBank::slugExists($slug, $exceptId)) {
            $slug = mb_substr($base, 0, 120) . '-' . $counter;
            $counter++;
        }
        return $slug;
    }
}
