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
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\AuthService;
use PDOException;

final class UserController
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) ($request->query['q'] ?? '')),
            'role' => trim((string) ($request->query['role'] ?? '')),
            'status' => trim((string) ($request->query['status'] ?? '')),
        ];
        $page = isset($request->query['page']) && is_numeric($request->query['page'])
            ? (int) $request->query['page']
            : 1;

        $pagination = User::paginateAdmin($filters, $page, self::PER_PAGE);

        return view('admin/users/index', [
            'title' => 'Manajemen Pengguna',
            'users' => $pagination['items'],
            'pagination' => $pagination,
            'filters' => $filters,
            'roles' => Role::all(),
            'currentAdminId' => Auth::id(),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $userId = (int) ($params['id'] ?? 0);
        $target = User::findWithRole($userId);
        if ($target === null) {
            abort(404, 'Pengguna tidak ditemukan.');
        }

        return view('admin/users/show', [
            'title' => 'Detail Pengguna',
            'target' => $target,
            'auditLogs' => User::recentAuditLogs($userId, 12),
            'isSelf' => Auth::id() === $userId,
        ]);
    }

    public function create(Request $request): Response
    {
        return view('admin/users/form', [
            'title' => 'Tambah Pengguna',
            'mode' => 'create',
            'target' => null,
            'roles' => Role::all(),
            'schools' => School::all(),
            'classes' => SchoolClass::all(),
            'isSelf' => false,
        ]);
    }

    public function store(Request $request): Response
    {
        $input = $this->extractUserInput($request);
        $password = (string) $request->post('password', '');
        $passwordConfirmation = (string) $request->post('password_confirmation', '');

        $validator = Validator::make(
            array_merge($input, [
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ]),
            [
                'name' => 'required|min:3|max:100',
                'email' => 'required|email|max:150|unique:users,email',
                'phone' => 'phone',
                'role_id' => 'required|integer',
                'is_active' => 'required|in:0,1',
                'password' => 'required|min:8|max:72|password_strength|confirmed',
            ],
            [
                'name' => 'Nama lengkap',
                'email' => 'Email',
                'phone' => 'Nomor telepon',
                'role_id' => 'Role',
                'is_active' => 'Status akun',
                'password' => 'Kata sandi awal',
            ]
        );

        if ($validator->fails()) {
            return $this->failForm('/admin/users/create', (string) $validator->first(), $input);
        }

        $resolved = $this->validateRoleSchoolClass($input);
        if (!$resolved['ok']) {
            return $this->failForm('/admin/users/create', $resolved['error'], $input);
        }

        $adminId = Auth::id();
        $ip = $request->ip();
        $record = [
            'role_id' => $resolved['role_id'],
            'school_id' => $resolved['school_id'],
            'class_id' => $resolved['class_id'],
            'name' => $input['name'],
            'email' => $input['email'],
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'phone' => $input['phone'] !== '' ? $input['phone'] : null,
            'is_active' => (int) $input['is_active'],
            'is_demo' => 0,
        ];

        try {
            $newId = Database::transaction(static function () use ($record, $resolved, $adminId, $ip): int {
                $id = User::create($record);
                AuditLog::record($adminId, 'user.created', 'user', $id, [
                    'role' => $resolved['role_name'],
                    'school_id' => $resolved['school_id'],
                    'class_id' => $resolved['class_id'],
                    'is_active' => $record['is_active'],
                ], $ip);
                return $id;
            });
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return $this->failForm('/admin/users/create', 'Email sudah terdaftar. Gunakan email lain.', $input);
            }
            throw $e;
        }

        Session::flash('success', 'Pengguna "' . $input['name'] . '" berhasil ditambahkan.');
        return redirect('/admin/users/' . $newId);
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(Request $request, array $params): Response
    {
        $userId = (int) ($params['id'] ?? 0);
        $target = User::findWithRole($userId);
        if ($target === null) {
            abort(404, 'Pengguna tidak ditemukan.');
        }

        return view('admin/users/form', [
            'title' => 'Edit Pengguna',
            'mode' => 'edit',
            'target' => $target,
            'roles' => Role::all(),
            'schools' => School::all(),
            'classes' => SchoolClass::all(),
            'isSelf' => Auth::id() === $userId,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $userId = (int) ($params['id'] ?? 0);
        $target = User::findWithRole($userId);
        if ($target === null) {
            abort(404, 'Pengguna tidak ditemukan.');
        }

        $redirectEdit = '/admin/users/' . $userId . '/edit';
        $input = $this->extractUserInput($request);
        $isSelf = Auth::id() === $userId;

        $validator = Validator::make(
            $input,
            [
                'name' => 'required|min:3|max:100',
                'email' => 'required|email|max:150|unique:users,email,' . $userId,
                'phone' => 'phone',
                'role_id' => 'required|integer',
                'is_active' => 'required|in:0,1',
            ],
            [
                'name' => 'Nama lengkap',
                'email' => 'Email',
                'phone' => 'Nomor telepon',
                'role_id' => 'Role',
                'is_active' => 'Status akun',
            ]
        );

        if ($validator->fails()) {
            return $this->failForm($redirectEdit, (string) $validator->first(), $input);
        }

        $resolved = $this->validateRoleSchoolClass($input);
        if (!$resolved['ok']) {
            return $this->failForm($redirectEdit, $resolved['error'], $input);
        }

        if ($isSelf && $resolved['role_name'] !== 'admin') {
            return $this->failForm($redirectEdit, 'Anda tidak dapat menurunkan role akun Anda sendiri.', $input);
        }
        if ($isSelf && (int) $input['is_active'] !== 1) {
            return $this->failForm($redirectEdit, 'Anda tidak dapat menonaktifkan akun Anda sendiri.', $input);
        }

        $adminId = Auth::id();
        $ip = $request->ip();
        $wasActive = (int) $target['is_active'];
        $newActive = (int) $input['is_active'];
        $oldRole = (string) $target['role_name'];
        $newRole = $resolved['role_name'];

        $updateData = [
            'role_id' => $resolved['role_id'],
            'school_id' => $resolved['school_id'],
            'class_id' => $resolved['class_id'],
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'] !== '' ? $input['phone'] : null,
            'is_active' => $newActive,
        ];

        try {
            Database::transaction(static function () use ($userId, $updateData, $wasActive, $newActive, $oldRole, $newRole, $target, $adminId, $ip): void {
                User::updateByAdmin($userId, $updateData);

                // Jika dinonaktifkan lewat form edit, naikkan session_version agar sesi lama tidak hidup lagi.
                if ($wasActive === 1 && $newActive === 0) {
                    User::setActive($userId, 0);
                }

                AuditLog::record($adminId, 'user.updated', 'user', $userId, [
                    'before' => [
                        'role' => $oldRole,
                        'school_id' => $target['school_id'],
                        'class_id' => $target['class_id'],
                        'is_active' => $wasActive,
                    ],
                    'after' => [
                        'role' => $newRole,
                        'school_id' => $updateData['school_id'],
                        'class_id' => $updateData['class_id'],
                        'is_active' => $newActive,
                    ],
                ], $ip);

                if ($oldRole !== $newRole) {
                    AuditLog::record($adminId, 'user.role_changed', 'user', $userId, [
                        'from' => $oldRole,
                        'to' => $newRole,
                    ], $ip);
                }
            });
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return $this->failForm($redirectEdit, 'Email sudah terdaftar. Gunakan email lain.', $input);
            }
            throw $e;
        }

        Session::flash('success', 'Data pengguna berhasil diperbarui.');
        return redirect('/admin/users/' . $userId);
    }

    /**
     * @param array<string, string> $params
     */
    public function toggle(Request $request, array $params): Response
    {
        $userId = (int) ($params['id'] ?? 0);
        $target = User::findWithRole($userId);
        if ($target === null) {
            abort(404, 'Pengguna tidak ditemukan.');
        }

        if (Auth::id() === $userId) {
            Session::flash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            return redirect('/admin/users/' . $userId);
        }

        $newActive = (int) $target['is_active'] === 1 ? 0 : 1;
        $action = $newActive === 1 ? 'user.activated' : 'user.deactivated';
        $adminId = Auth::id();
        $ip = $request->ip();

        Database::transaction(static function () use ($userId, $newActive, $action, $adminId, $ip): void {
            User::setActive($userId, $newActive);
            AuditLog::record($adminId, $action, 'user', $userId, ['is_active' => $newActive], $ip);
        });

        Session::flash(
            'success',
            $newActive === 1
                ? 'Akun "' . $target['name'] . '" berhasil diaktifkan.'
                : 'Akun "' . $target['name'] . '" berhasil dinonaktifkan dan sesi lamanya diakhiri.'
        );
        return redirect('/admin/users');
    }

    /**
     * @param array<string, string> $params
     */
    public function resetPassword(Request $request, array $params): Response
    {
        $userId = (int) ($params['id'] ?? 0);
        $target = User::findWithRole($userId);
        if ($target === null) {
            abort(404, 'Pengguna tidak ditemukan.');
        }

        $redirectEdit = '/admin/users/' . $userId . '/edit';
        if (Auth::id() === $userId) {
            Session::flash('error', 'Gunakan halaman Profil untuk mengganti kata sandi akun Anda sendiri.');
            return redirect($redirectEdit);
        }

        $password = (string) $request->post('password', '');
        $confirmation = (string) $request->post('password_confirmation', '');

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => 'required|min:8|max:72|password_strength|confirmed'],
            ['password' => 'Kata sandi baru']
        );

        if ($validator->fails()) {
            Session::flash('error', (string) $validator->first());
            return redirect($redirectEdit);
        }

        $result = (new AuthService())->resetPasswordByAdmin($userId, (int) Auth::id(), $password, $request->ip());
        if (!($result['ok'] ?? false)) {
            Session::flash('error', (string) ($result['error'] ?? 'Gagal mereset kata sandi.'));
            return redirect($redirectEdit);
        }

        Session::flash(
            'success',
            'Kata sandi untuk "' . $target['name'] . '" berhasil direset. Seluruh sesi lama pengguna telah dibatalkan.'
        );
        return redirect('/admin/users/' . $userId);
    }

    /**
     * @return array<string, string>
     */
    private function extractUserInput(Request $request): array
    {
        return [
            'name' => trim((string) $request->post('name', '')),
            'email' => strtolower(trim((string) $request->post('email', ''))),
            'phone' => trim((string) $request->post('phone', '')),
            'role_id' => trim((string) $request->post('role_id', '')),
            'school_id' => trim((string) $request->post('school_id', '')),
            'class_id' => trim((string) $request->post('class_id', '')),
            'is_active' => trim((string) $request->post('is_active', '1')),
        ];
    }

    /**
     * Validasi keterkaitan role, sekolah, dan kelas di server.
     *
     * @param array<string, string> $input
     * @return array{ok: true, role_id: int, role_name: string, school_id: ?int, class_id: ?int}|array{ok: false, error: string}
     */
    private function validateRoleSchoolClass(array $input): array
    {
        $role = Role::find((int) $input['role_id']);
        if ($role === null) {
            return ['ok' => false, 'error' => 'Role yang dipilih tidak valid.'];
        }

        $roleName = (string) $role['name'];
        $schoolId = $input['school_id'] !== '' ? (int) $input['school_id'] : null;
        $classId = $input['class_id'] !== '' ? (int) $input['class_id'] : null;

        // Admin dan masyarakat tidak terikat sekolah maupun kelas.
        if (!in_array($roleName, ['guru', 'siswa'], true)) {
            $schoolId = null;
            $classId = null;
        }

        // Hanya siswa yang boleh terikat kelas.
        if ($roleName !== 'siswa') {
            $classId = null;
        }

        if ($schoolId !== null) {
            if ($schoolId <= 0 || School::find($schoolId) === null) {
                return ['ok' => false, 'error' => 'Sekolah yang dipilih tidak ditemukan.'];
            }
        }

        if ($classId !== null) {
            if ($schoolId === null) {
                return ['ok' => false, 'error' => 'Pilih sekolah terlebih dahulu sebelum memilih kelas.'];
            }
            $class = SchoolClass::find($classId);
            if ($class === null) {
                return ['ok' => false, 'error' => 'Kelas yang dipilih tidak ditemukan.'];
            }
            if ((int) $class['school_id'] !== $schoolId) {
                return ['ok' => false, 'error' => 'Kelas yang dipilih tidak berada di sekolah tersebut.'];
            }
        }

        return [
            'ok' => true,
            'role_id' => (int) $role['id'],
            'role_name' => $roleName,
            'school_id' => $schoolId,
            'class_id' => $classId,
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
