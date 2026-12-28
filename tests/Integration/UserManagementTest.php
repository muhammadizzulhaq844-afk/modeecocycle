<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Role;
use App\Models\User;
use App\Models\WasteCategory;

TestCase::run('Integrasi: manajemen pengguna & kategori sampah (Tahap 2)', static function (): void {
    $pdo = Database::connection();
    $suffix = bin2hex(random_bytes(4));
    $createdUserIds = [];
    $createdCategoryIds = [];

    try {
        $masyarakatRole = Role::findByName('masyarakat');
        $siswaRole = Role::findByName('siswa');
        TestCase::assertTrue($masyarakatRole !== null && $siswaRole !== null, 'Role masyarakat dan siswa tersedia');

        // 1. Tambah pengguna oleh admin
        $email = 'u2_' . $suffix . '@example.test';
        $userId = User::create([
            'role_id' => (int) $masyarakatRole['id'],
            'school_id' => null,
            'class_id' => null,
            'name' => 'Pengguna Tahap Dua',
            'email' => $email,
            'password_hash' => password_hash('InitPass123!', PASSWORD_DEFAULT),
            'phone' => '081200001111',
            'is_active' => 1,
            'is_demo' => 0,
        ]);
        $createdUserIds[] = $userId;
        TestCase::assertTrue($userId > 0, 'Admin dapat membuat pengguna baru');

        // 2. Pencarian & filter daftar pengguna
        $list = User::paginateAdmin(['q' => $suffix, 'role' => 'masyarakat', 'status' => 'active'], 1, 15);
        $ids = array_map(static fn (array $row): int => (int) $row['id'], $list['items']);
        TestCase::assertTrue(in_array($userId, $ids, true), 'Pencarian & filter pengguna menemukan pengguna baru');

        $wrongRole = User::paginateAdmin(['q' => $suffix, 'role' => 'guru'], 1, 15);
        TestCase::assertSame(0, $wrongRole['total'], 'Filter role guru tidak memunculkan akun masyarakat');

        // 3. Pembaruan profil sendiri hanya mengubah nama & telepon (role tidak berubah)
        User::updateProfile($userId, 'Nama Baru Profil', '081299998888');
        $afterProfile = User::findWithRole($userId);
        TestCase::assertSame('Nama Baru Profil', $afterProfile['name'] ?? null, 'Profil berhasil mengubah nama');
        TestCase::assertSame('081299998888', $afterProfile['phone'] ?? null, 'Profil berhasil mengubah telepon');
        TestCase::assertSame('masyarakat', $afterProfile['role_name'] ?? null, 'Update profil tidak mengubah role');

        // 4. Admin mengubah role & menonaktifkan akun (session_version naik)
        $beforeVer = (int) ($afterProfile['session_version'] ?? 0);
        User::updateByAdmin($userId, [
            'role_id' => (int) $siswaRole['id'],
            'school_id' => null,
            'class_id' => null,
            'name' => 'Siswa Tahap Dua',
            'email' => $email,
            'phone' => '081299998888',
            'is_active' => 1,
        ]);
        $afterAdminEdit = User::findWithRole($userId);
        TestCase::assertSame('siswa', $afterAdminEdit['role_name'] ?? null, 'Admin dapat mengubah role pengguna');

        User::setActive($userId, 0);
        $afterDeactivate = User::findWithRole($userId);
        TestCase::assertSame(0, (int) ($afterDeactivate['is_active'] ?? -1), 'Akun berhasil dinonaktifkan');
        TestCase::assertSame($beforeVer + 1, (int) ($afterDeactivate['session_version'] ?? -1), 'Nonaktifkan akun menaikkan session_version');

        // 5. CRUD kategori sampah
        $catName = 'Kategori Uji ' . $suffix;
        $catSlug = WasteCategory::slugify($catName);
        $catId = WasteCategory::create([
            'name' => $catName,
            'slug' => $catSlug,
            'description' => 'Deskripsi uji kategori sampah',
            'unit' => 'kg',
            'eco_points_per_unit' => 3.5,
            'is_active' => 1,
        ]);
        $createdCategoryIds[] = $catId;
        TestCase::assertTrue($catId > 0, 'Kategori sampah baru berhasil dibuat');

        $cat = WasteCategory::find($catId);
        TestCase::assertSame($catSlug, $cat['slug'] ?? null, 'Slug kategori tersimpan dengan benar');

        WasteCategory::update($catId, [
            'name' => $catName . ' Edit',
            'slug' => WasteCategory::slugify($catName . ' Edit'),
            'description' => 'Deskripsi diperbarui',
            'unit' => 'liter',
            'eco_points_per_unit' => 4.25,
            'is_active' => 1,
        ]);
        $catUpdated = WasteCategory::find($catId);
        TestCase::assertSame('liter', $catUpdated['unit'] ?? null, 'Satuan kategori berhasil diperbarui');
        TestCase::assertSame('4.25', number_format((float) ($catUpdated['eco_points_per_unit'] ?? 0), 2, '.', ''), 'Tarif poin kategori berhasil diperbarui');

        WasteCategory::setActive($catId, 0);
        TestCase::assertSame(0, (int) (WasteCategory::find($catId)['is_active'] ?? -1), 'Kategori berhasil dinonaktifkan');

        // Pencarian kategori
        $catSearch = WasteCategory::paginate(['q' => $suffix, 'status' => 'inactive'], 1, 15);
        $catIds = array_map(static fn (array $r): int => (int) $r['id'], $catSearch['items']);
        TestCase::assertTrue(in_array($catId, $catIds, true), 'Pencarian & filter kategori nonaktif berjalan');

        // Hapus kategori yang belum digunakan
        $deleted = WasteCategory::deleteIfUnused($catId);
        TestCase::assertTrue($deleted, 'Kategori yang belum digunakan dapat dihapus');
        TestCase::assertTrue(WasteCategory::find($catId) === null, 'Kategori terhapus dari database');
        $createdCategoryIds = array_filter($createdCategoryIds, static fn (int $id): bool => $id !== $catId);
    } finally {
        foreach ($createdCategoryIds as $catId) {
            $pdo->prepare('DELETE FROM waste_categories WHERE id = ?')->execute([$catId]);
        }
        foreach ($createdUserIds as $userId) {
            $pdo->prepare('DELETE FROM audit_logs WHERE user_id = ? OR (entity_type = ? AND entity_id = ?)')
                ->execute([$userId, 'user', $userId]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        }
    }
});
