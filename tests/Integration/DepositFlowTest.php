<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\CoinBalance;
use App\Models\PenerimaProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\WasteBank;
use App\Models\WasteBankCategory;
use App\Models\WasteCategory;
use App\Models\WasteSubmission;
use App\Models\WasteSubmissionItem;
use App\Services\PointService;
use App\Services\SubmissionService;

TestCase::run('Integrasi: setoran sampah — pengguna/guru, penerima, dan koin per penerima', static function (): void {
    $pdo = Database::connection();
    $suffix = bin2hex(random_bytes(4));
    $service = new SubmissionService();
    $createdUserIds = [];
    $createdCategoryIds = [];
    $createdBankIds = [];

    try {
        $adminRole = Role::findByName('admin');
        $guruRole = Role::findByName('guru');
        $siswaRole = Role::findByName('siswa');
        $wargaRole = Role::findByName('masyarakat');
        $penerimaRole = Role::findByName('penerima');
        TestCase::assertTrue(
            $adminRole !== null && $guruRole !== null && $siswaRole !== null && $wargaRole !== null && $penerimaRole !== null,
            'Role admin, guru, siswa, masyarakat, penerima tersedia'
        );

        $makeUser = static function (int $roleId, string $prefix, string $name) use (&$createdUserIds): int {
            $id = User::create([
                'role_id' => $roleId,
                'school_id' => null,
                'class_id' => null,
                'name' => $name,
                'email' => $prefix . '_' . bin2hex(random_bytes(4)) . '@example.test',
                'password_hash' => password_hash('DepositPass123!', PASSWORD_DEFAULT),
                'phone' => null,
                'is_active' => 1,
                'is_demo' => 0,
            ]);
            $createdUserIds[] = $id;
            return $id;
        };

        $adminId = $makeUser((int) $adminRole['id'], 'depadmin', 'Admin Setor ' . $suffix);
        $guruId = $makeUser((int) $guruRole['id'], 'depguru', 'Guru Setor ' . $suffix);
        $siswaId = $makeUser((int) $siswaRole['id'], 'depsiswa', 'Siswa Setor ' . $suffix);
        $siswa2Id = $makeUser((int) $siswaRole['id'], 'depsiswa2', 'Siswa Dua Setor ' . $suffix);
        $wargaId = $makeUser((int) $wargaRole['id'], 'depwarga', 'Warga Setor ' . $suffix);
        $penerimaAId = $makeUser((int) $penerimaRole['id'], 'depperima', 'Penerima Udin ' . $suffix);
        $penerimaBId = $makeUser((int) $penerimaRole['id'], 'depperima2', 'Penerima Erna ' . $suffix);
        $penerimaInactiveId = $makeUser((int) $penerimaRole['id'], 'depperima3', 'Penerima Nonaktif ' . $suffix);

        $makeCategory = static function (string $name, string $slugPrefix, float $defaultRate, int $active) use (&$createdCategoryIds): int {
            $id = WasteCategory::create([
                'name' => $name,
                'slug' => WasteCategory::slugify($slugPrefix),
                'description' => 'Kategori uji setoran',
                'unit' => 'kg',
                'eco_points_per_unit' => $defaultRate,
                'is_active' => $active,
            ]);
            $createdCategoryIds[] = $id;
            return $id;
        };

        $catA = $makeCategory('Kategori Uji A ' . $suffix, 'kategori-uji-a-' . $suffix, 5.00, 1);
        $catB = $makeCategory('Kategori Uji B ' . $suffix, 'kategori-uji-b-' . $suffix, 4.00, 1);
        $inactiveCat = $makeCategory('Kategori Nonaktif ' . $suffix, 'kategori-nonaktif-' . $suffix, 9.00, 0);
        $zeroCat = $makeCategory('Kategori Nol ' . $suffix, 'kategori-nol-' . $suffix, 0.00, 1);

        $makeBank = static function (string $name, string $slugPrefix, int $active, int $ownerId) use (&$createdBankIds): int {
            $id = WasteBank::create([
                'name' => $name,
                'slug' => WasteBank::slugify($slugPrefix),
                'address' => 'Jl. Uji Setoran No. 1',
                'city' => 'Kota Uji',
                'phone' => '0812000000',
                'operating_hours' => 'Senin-Jumat, 08.00-16.00',
                'description' => 'Lokasi uji penerima',
                'is_active' => $active,
                'owner_user_id' => $ownerId,
            ]);
            $createdBankIds[] = $id;
            return $id;
        };

        $bankA = $makeBank('Lokasi Uji A ' . $suffix, 'bank-uji-a-' . $suffix, 1, $penerimaAId);
        $bankB = $makeBank('Lokasi Uji B ' . $suffix, 'bank-uji-b-' . $suffix, 1, $penerimaBId);
        $bankInactive = $makeBank('Lokasi Uji Nonaktif ' . $suffix, 'bank-uji-nonaktif-' . $suffix, 0, $penerimaInactiveId);

        $makeProfile = static function (int $userId, int $bankId) {
            PenerimaProfile::upsert($userId, [
                'ktp_number' => '320101010101' . str_pad((string) ($userId % 10000), 4, '0', STR_PAD_LEFT),
                'wa_number' => '0812000000' . ($userId % 100),
                'location_name' => 'Lokasi Uji ' . $userId,
                'address' => 'Jl. Uji Penerima',
                'city' => 'Kota Uji',
                'waste_bank_id' => $bankId,
                'coin_rate' => '1',
                'min_withdraw' => 0,
                'is_complete' => 1,
            ]);
        };
        $makeProfile($penerimaAId, $bankA);
        $makeProfile($penerimaBId, $bankB);
        $makeProfile($penerimaInactiveId, $bankInactive);

        // Tarif koin: penerima A (bank A) catA 10/kg, catB 5/kg, nol 0; penerima B hanya catA 7/kg.
        WasteBankCategory::upsert($bankA, $catA, 10.00, 1);
        WasteBankCategory::upsert($bankA, $catB, 5.00, 1);
        WasteBankCategory::upsert($bankA, $zeroCat, 0.00, 1);
        WasteBankCategory::upsert($bankA, $inactiveCat, 9.00, 1);
        WasteBankCategory::upsert($bankB, $catA, 7.00, 1);
        WasteBankCategory::upsert($bankInactive, $catA, 8.00, 1);

        // 1. Pengajuan valid multi-item oleh pengguna ke penerima A.
        $created = $service->create($siswaId, 'siswa', [
            'receiver_id' => (string) $penerimaAId,
            'note' => 'Botol plastik dan kertas bersih',
            'items' => [
                ['category_id' => (string) $catA, 'estimated_weight' => '2', 'points_per_unit' => '999'],
                ['category_id' => (string) $catB, 'estimated_weight' => '1'],
            ],
        ], null, '203.0.113.20');
        TestCase::assertTrue(($created['ok'] ?? false) === true, 'Pengguna berhasil membuat pengajuan multi-item tanpa foto');
        $sub1 = (int) ($created['submission_id'] ?? 0);
        TestCase::assertTrue($sub1 > 0, 'ID pengajuan pertama tersimpan');

        $sub1Row = WasteSubmission::find($sub1);
        TestCase::assertSame('pending', $sub1Row['status'] ?? null, 'Pengajuan baru berstatus pending');
        TestCase::assertSame($bankA, (int) ($sub1Row['bank_id'] ?? 0), 'Lokasi penerima tujuan tersimpan');
        TestCase::assertSame($penerimaAId, (int) ($sub1Row['receiver_id'] ?? 0), 'Penerima tujuan tersimpan');
        TestCase::assertSame(25, (int) ($sub1Row['estimated_points'] ?? -1), 'Estimasi koin = round(2x10) + round(1x5) = 25');
        TestCase::assertSame(0, (int) ($sub1Row['points_awarded'] ?? -1), 'Pengajuan pending belum memberi koin');

        $sub1Items = WasteSubmissionItem::bySubmission($sub1);
        TestCase::assertSame(2, count($sub1Items), 'Dua item tersimpan pada pengajuan');
        $itemMap = [];
        foreach ($sub1Items as $item) {
            $itemMap[(int) $item['category_id']] = $item;
        }
        TestCase::assertSame('10.00', number_format((float) ($itemMap[$catA]['points_per_unit'] ?? 0), 2, '.', ''), 'Snapshot tarif penerima untuk kategori A = 10.00 (nilai dari browser diabaikan)');
        TestCase::assertSame('5.00', number_format((float) ($itemMap[$catB]['points_per_unit'] ?? 0), 2, '.', ''), 'Snapshot tarif penerima untuk kategori B = 5.00');
        TestCase::assertSame('kg', $itemMap[$catA]['unit'] ?? null, 'Satuan kategori tersimpan (kg)');

        TestCase::assertSame(0, (int) (User::findWithRole($siswaId)['eco_points_balance'] ?? -1), 'Saldo pengguna belum berubah setelah mengajukan');
        TestCase::assertSame(0, CoinBalance::balance($siswaId, $penerimaAId), 'Koin di penerima A masih 0');
        $ledgerStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM eco_point_transactions WHERE reference_type = 'waste_submission' AND reference_id = ?"
        );
        $ledgerStmt->execute([$sub1]);
        TestCase::assertSame(0, (int) $ledgerStmt->fetchColumn(), 'Belum ada buku besar untuk pengajuan pending');

        // 2. Validasi server saat pengajuan.
        $badAttempts = [
            'berat 0 ditolak' => ['receiver_id' => (string) $penerimaAId, 'items' => [['category_id' => (string) $catA, 'estimated_weight' => '0']]],
            'berat negatif ditolak' => ['receiver_id' => (string) $penerimaAId, 'items' => [['category_id' => (string) $catA, 'estimated_weight' => '-2']]],
            'berat bukan angka ditolak' => ['receiver_id' => (string) $penerimaAId, 'items' => [['category_id' => (string) $catA, 'estimated_weight' => 'dua']]],
            'berat di atas 1000 ditolak' => ['receiver_id' => (string) $penerimaAId, 'items' => [['category_id' => (string) $catA, 'estimated_weight' => '1000.01']]],
            'tanpa item ditolak' => ['receiver_id' => (string) $penerimaAId, 'items' => []],
            'kategori tidak diterima penerima ditolak' => ['receiver_id' => (string) $penerimaBId, 'items' => [['category_id' => (string) $catB, 'estimated_weight' => '1']]],
            'kategori nonaktif ditolak' => ['receiver_id' => (string) $penerimaAId, 'items' => [['category_id' => (string) $inactiveCat, 'estimated_weight' => '1']]],
            'kategori ganda ditolak' => ['receiver_id' => (string) $penerimaAId, 'items' => [
                ['category_id' => (string) $catA, 'estimated_weight' => '1'],
                ['category_id' => (string) $catA, 'estimated_weight' => '2'],
            ]],
            'penerima dengan lokasi nonaktif ditolak' => ['receiver_id' => (string) $penerimaInactiveId, 'items' => [['category_id' => (string) $catA, 'estimated_weight' => '1']]],
            'penerima tidak ditemukan ditolak' => ['receiver_id' => '999999', 'items' => [['category_id' => (string) $catA, 'estimated_weight' => '1']]],
            'catatan lebih dari 255 karakter ditolak' => ['receiver_id' => (string) $penerimaAId, 'note' => str_repeat('a', 256), 'items' => [['category_id' => (string) $catA, 'estimated_weight' => '1']]],
            'lebih dari 10 item ditolak' => ['receiver_id' => (string) $penerimaAId, 'items' => array_fill(0, 11, ['category_id' => (string) $catA, 'estimated_weight' => '1'])],
        ];
        foreach ($badAttempts as $label => $payload) {
            $attempt = $service->create($siswaId, 'siswa', $payload, null, '203.0.113.20');
            TestCase::assertTrue(($attempt['ok'] ?? true) === false, 'Validasi pengajuan: ' . $label);
        }

        $adminAttempt = $service->create($adminId, 'admin', ['receiver_id' => (string) $penerimaAId, 'items' => [['category_id' => (string) $catA, 'estimated_weight' => '1']]]);
        TestCase::assertTrue(($adminAttempt['ok'] ?? true) === false, 'Admin ditolak membuat pengajuan setoran');
        $penerimaAttempt = $service->create($penerimaAId, 'penerima', ['receiver_id' => (string) $penerimaAId, 'items' => [['category_id' => (string) $catA, 'estimated_weight' => '1']]]);
        TestCase::assertTrue(($penerimaAttempt['ok'] ?? true) === false, 'Penerima ditolak membuat pengajuan setoran');

        $guruAttempt = $service->create($guruId, 'guru', ['receiver_id' => (string) $penerimaAId, 'items' => [['category_id' => (string) $catA, 'estimated_weight' => '1']]]);
        TestCase::assertTrue(($guruAttempt['ok'] ?? false) === true, 'Guru boleh membuat pengajuan setoran');
        $guruSub = (int) ($guruAttempt['submission_id'] ?? 0);

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM waste_submissions WHERE user_id = ?');
        $countStmt->execute([$siswaId]);
        TestCase::assertSame(1, (int) $countStmt->fetchColumn(), 'Pengajuan tidak valid tidak tersimpan di database');

        // 3. Kepemilikan data: daftar pengguna hanya memuat miliknya sendiri.
        $siswaList = WasteSubmission::paginateForUser($siswaId, [], 1, 50);
        $siswaIds = array_map(static fn (array $r): int => (int) $r['id'], $siswaList['items']);
        TestCase::assertTrue(in_array($sub1, $siswaIds, true), 'Daftar pengajuan pengguna memuat miliknya');
        $siswa2List = WasteSubmission::paginateForUser($siswa2Id, [], 1, 50);
        TestCase::assertSame(0, (int) $siswa2List['total'], 'Pengguna lain tidak melihat pengajuan pengguna pertama');

        $penerimaAList = WasteSubmission::paginateForReceiver($penerimaAId, [], 1, 50);
        $penerimaAIds = array_map(static fn (array $r): int => (int) $r['id'], $penerimaAList['items']);
        TestCase::assertTrue(in_array($sub1, $penerimaAIds, true), 'Penerima A melihat setoran yang ditujukan kepadanya');
        $penerimaBList = WasteSubmission::paginateForReceiver($penerimaBId, [], 1, 50);
        TestCase::assertSame(0, (int) $penerimaBList['total'], 'Penerima B tidak melihat setoran untuk penerima A');

        // 4. Hanya penerima tujuan yang boleh menyetujui, dengan validasi berat aktual.
        $itemA = (int) $itemMap[$catA]['id'];
        $itemB = (int) $itemMap[$catB]['id'];

        $wrongReceiver = $service->approve($sub1, $penerimaBId, [$itemA => '2.5', $itemB => '0.4'], '203.0.113.20');
        TestCase::assertTrue(($wrongReceiver['ok'] ?? true) === false && (int) ($wrongReceiver['status'] ?? 0) === 403, 'Penerima lain ditolak menyetujui pengajuan');
        $adminApprove = $service->approve($sub1, $adminId, [$itemA => '2.5', $itemB => '0.4'], '203.0.113.20');
        TestCase::assertTrue(($adminApprove['ok'] ?? true) === false, 'Admin ditolak menyetujui pengajuan (tidak boleh memberi koin)');

        $approveBad = [
            'tanpa berat aktual ditolak' => [],
            'berat aktual sebagian ditolak' => [$itemA => '2.5'],
            'berat aktual 0 ditolak' => [$itemA => '0', $itemB => '1'],
            'berat aktual negatif ditolak' => [$itemA => '-1', $itemB => '1'],
            'berat aktual bukan angka ditolak' => [$itemA => 'dua', $itemB => '1'],
            'berat aktual di atas 1000 ditolak' => [$itemA => '1000.01', $itemB => '1'],
        ];
        foreach ($approveBad as $label => $weights) {
            $attempt = $service->approve($sub1, $penerimaAId, $weights, '203.0.113.20');
            TestCase::assertTrue(($attempt['ok'] ?? true) === false, 'Validasi verifikasi: ' . $label);
        }
        TestCase::assertSame('pending', WasteSubmission::find($sub1)['status'] ?? null, 'Pengajuan tetap pending setelah verifikasi tidak valid');

        // 5. Penerima A menyetujui dengan berat aktual: pending -> approved, koin BELUM diberikan.
        $approve = $service->approve($sub1, $penerimaAId, [$itemA => '2.5', $itemB => '0.4'], '203.0.113.20');
        TestCase::assertTrue(($approve['ok'] ?? false) === true, 'Penerima A berhasil menyetujui pengajuan dengan berat aktual');
        $afterApprove = WasteSubmission::find($sub1);
        TestCase::assertSame('approved', $afterApprove['status'] ?? null, 'Status pengajuan menjadi approved');
        TestCase::assertSame($penerimaAId, (int) ($afterApprove['verified_by'] ?? 0), 'verified_by terisi penerima A');
        TestCase::assertTrue(($afterApprove['verified_at'] ?? null) !== null, 'verified_at terisi');
        TestCase::assertSame(0, (int) ($afterApprove['points_awarded'] ?? -1), 'Koin belum diberikan saat status approved');
        TestCase::assertSame(0, CoinBalance::balance($siswaId, $penerimaAId), 'Saldo koin penerima A belum bertambah saat approved');

        $approveAgain = $service->approve($sub1, $penerimaAId, [$itemA => '3', $itemB => '3'], '203.0.113.20');
        TestCase::assertTrue(($approveAgain['ok'] ?? true) === false, 'Pengajuan approved tidak dapat disetujui ulang');
        $rejectApproved = $service->reject($sub1, $penerimaAId, 'Alasan penolakan uji setelah approved', '203.0.113.20');
        TestCase::assertTrue(($rejectApproved['ok'] ?? true) === false, 'Pengajuan approved tidak dapat ditolak');

        // 6. Penerima A menyelesaikan: approved -> completed, koin = berat aktual x tarif snapshot.
        $wrongComplete = $service->complete($sub1, $penerimaBId, '203.0.113.20');
        TestCase::assertTrue(($wrongComplete['ok'] ?? true) === false, 'Penerima lain ditolak menyelesaikan pengajuan');
        $complete = $service->complete($sub1, $penerimaAId, '203.0.113.20');
        TestCase::assertTrue(($complete['ok'] ?? false) === true, 'Penerima A berhasil menyelesaikan pengajuan');
        TestCase::assertSame(27, (int) ($complete['points_awarded'] ?? -1), 'Koin = round(2.5x10) + round(0.4x5) = 25 + 2 = 27');
        TestCase::assertSame(27, (int) ($complete['balance_after'] ?? -1), 'Saldo koin di penerima A setelah penyelesaian = 27');

        $afterComplete = WasteSubmission::find($sub1);
        TestCase::assertSame('completed', $afterComplete['status'] ?? null, 'Status pengajuan menjadi completed');
        TestCase::assertSame(27, (int) ($afterComplete['points_awarded'] ?? -1), 'points_awarded pengajuan tersimpan 27');
        TestCase::assertSame($penerimaAId, (int) ($afterComplete['completed_by'] ?? 0), 'completed_by terisi penerima A');
        TestCase::assertSame(27, CoinBalance::balance($siswaId, $penerimaAId), 'Koin pengguna tercatat 27 di penerima A');
        TestCase::assertSame(0, CoinBalance::balance($siswaId, $penerimaBId), 'Koin pengguna tidak tercatat di penerima B');
        TestCase::assertSame(27, (int) (User::findWithRole($siswaId)['eco_points_balance'] ?? -1), 'Total koin pengguna menjadi 27');

        $ledgerStmt->execute([$sub1]);
        TestCase::assertSame(1, (int) $ledgerStmt->fetchColumn(), 'Tepat satu baris buku besar untuk pengajuan selesai');
        $ledgerRowStmt = $pdo->prepare(
            "SELECT * FROM eco_point_transactions WHERE reference_type = 'waste_submission' AND reference_id = ? AND user_id = ?"
        );
        $ledgerRowStmt->execute([$sub1, $siswaId]);
        $ledgerRows = $ledgerRowStmt->fetchAll();
        TestCase::assertSame('deposit_reward', $ledgerRows[0]['type'] ?? null, 'Tipe transaksi deposit_reward');
        TestCase::assertSame($penerimaAId, (int) ($ledgerRows[0]['penerima_id'] ?? 0), 'Buku besar mencatat penerima A');
        TestCase::assertSame(27, (int) ($ledgerRows[0]['amount'] ?? -1), 'Jumlah transaksi 27');
        TestCase::assertSame(27, (int) ($ledgerRows[0]['balance_after'] ?? -1), 'balance_after transaksi 27');

        // 7. Completed bersifat final.
        $completeAgain = $service->complete($sub1, $penerimaAId, '203.0.113.20');
        TestCase::assertTrue(($completeAgain['ok'] ?? true) === false, 'Pengajuan completed tidak dapat diselesaikan ulang');
        TestCase::assertSame(27, CoinBalance::balance($siswaId, $penerimaAId), 'Koin di penerima A tetap 27 setelah percobaan ulang');

        // 8. Perubahan tarif setelah pengajuan: penyelesaian tetap memakai snapshot tarif lama.
        $created2 = $service->create($wargaId, 'masyarakat', [
            'receiver_id' => (string) $penerimaAId,
            'note' => 'Kardus warga',
            'items' => [['category_id' => (string) $catA, 'estimated_weight' => '1']],
        ], null, '203.0.113.21');
        TestCase::assertTrue(($created2['ok'] ?? false) === true, 'Masyarakat berhasil membuat pengajuan');
        $sub2 = (int) ($created2['submission_id'] ?? 0);
        $sub2Items = WasteSubmissionItem::bySubmission($sub2);
        $sub2ItemId = (int) ($sub2Items[0]['id'] ?? 0);

        WasteBankCategory::upsert($bankA, $catA, 20.00, 1);
        $approve2 = $service->approve($sub2, $penerimaAId, [$sub2ItemId => '1'], '203.0.113.21');
        TestCase::assertTrue(($approve2['ok'] ?? false) === true, 'Penerima A menyetujui pengajuan masyarakat');
        $complete2 = $service->complete($sub2, $penerimaAId, '203.0.113.21');
        TestCase::assertTrue(($complete2['ok'] ?? false) === true, 'Penerima A menyelesaikan pengajuan masyarakat');
        TestCase::assertSame(10, (int) ($complete2['points_awarded'] ?? -1), 'Koin memakai snapshot tarif lama: 1 x 10 = 10 (bukan 1 x 20)');
        TestCase::assertSame(10, CoinBalance::balance($wargaId, $penerimaAId), 'Koin masyarakat di penerima A = 10');
        TestCase::assertSame(0, CoinBalance::balance($wargaId, $penerimaBId), 'Koin masyarakat di penerima B = 0');

        // 9. Penolakan pengajuan pending oleh penerima tujuan.
        $created3 = $service->create($siswa2Id, 'siswa', [
            'receiver_id' => (string) $penerimaBId,
            'note' => 'Kardus ke penerima B',
            'items' => [['category_id' => (string) $catA, 'estimated_weight' => '1']],
        ]);
        TestCase::assertTrue(($created3['ok'] ?? false) === true, 'Siswa kedua membuat pengajuan ke penerima B');
        $sub3 = (int) ($created3['submission_id'] ?? 0);

        $shortReason = $service->reject($sub3, $penerimaBId, 'x', '203.0.113.21');
        TestCase::assertTrue(($shortReason['ok'] ?? true) === false, 'Tolak dengan alasan terlalu pendek ditolak');
        $longReason = $service->reject($sub3, $penerimaBId, str_repeat('a', 256), '203.0.113.21');
        TestCase::assertTrue(($longReason['ok'] ?? true) === false, 'Tolak dengan alasan lebih dari 255 karakter ditolak');
        $wrongReject = $service->reject($sub3, $penerimaAId, 'Penerima salah menolak pengajuan', '203.0.113.21');
        TestCase::assertTrue(($wrongReject['ok'] ?? true) === false, 'Penerima lain ditolak menolak pengajuan');

        $rejectOk = $service->reject($sub3, $penerimaBId, 'Jumlah tidak sesuai dengan foto bukti.', '203.0.113.21');
        TestCase::assertTrue(($rejectOk['ok'] ?? false) === true, 'Penerima B berhasil menolak pengajuan dengan alasan');
        $sub3Row = WasteSubmission::find($sub3);
        TestCase::assertSame('rejected', $sub3Row['status'] ?? null, 'Status pengajuan menjadi rejected');
        TestCase::assertSame('Jumlah tidak sesuai dengan foto bukti.', $sub3Row['rejection_reason'] ?? null, 'Alasan penolakan tersimpan');
        TestCase::assertSame(0, CoinBalance::balance($siswa2Id, $penerimaBId), 'Pengajuan ditolak tidak memberi koin');

        // 10. Kategori bertarif 0: selesai tanpa koin dan tanpa baris buku besar.
        $createdZero = $service->create($wargaId, 'masyarakat', [
            'receiver_id' => (string) $penerimaAId,
            'note' => 'Sampah residu',
            'items' => [['category_id' => (string) $zeroCat, 'estimated_weight' => '3']],
        ]);
        TestCase::assertTrue(($createdZero['ok'] ?? false) === true, 'Pengajuan kategori 0 koin dapat dibuat');
        $subZero = (int) ($createdZero['submission_id'] ?? 0);
        $zeroItems = WasteSubmissionItem::bySubmission($subZero);
        $zeroItemId = (int) ($zeroItems[0]['id'] ?? 0);
        $approveZero = $service->approve($subZero, $penerimaAId, [$zeroItemId => '2.5'], '203.0.113.21');
        TestCase::assertTrue(($approveZero['ok'] ?? false) === true, 'Pengajuan kategori 0 koin dapat disetujui');
        $completeZero = $service->complete($subZero, $penerimaAId, '203.0.113.21');
        TestCase::assertTrue(($completeZero['ok'] ?? false) === true, 'Pengajuan kategori 0 koin dapat diselesaikan');
        TestCase::assertSame(0, (int) ($completeZero['points_awarded'] ?? -1), 'Koin kategori 0 = 0');
        TestCase::assertSame(10, CoinBalance::balance($wargaId, $penerimaAId), 'Koin masyarakat tidak berubah untuk kategori 0 koin');
        $ledgerStmt->execute([$subZero]);
        TestCase::assertSame(0, (int) $ledgerStmt->fetchColumn(), 'Kategori 0 koin tidak membuat baris buku besar');

        // 11. Pengajuan pending tidak dapat langsung diselesaikan.
        $completePending = $service->complete($sub3, $penerimaBId, '203.0.113.20');
        TestCase::assertTrue(($completePending['ok'] ?? true) === false, 'Pengajuan rejected tidak dapat diselesaikan');
        $completeGuruPending = $service->complete($guruSub, $penerimaAId, '203.0.113.20');
        TestCase::assertTrue(($completeGuruPending['ok'] ?? true) === false, 'Pengajuan pending tidak dapat langsung diselesaikan');

        // 12. Idempotensi buku besar: referensi ganda ditolak.
        $created4 = $service->create($siswaId, 'siswa', [
            'receiver_id' => (string) $penerimaAId,
            'note' => 'Uji referensi ganda',
            'items' => [['category_id' => (string) $catA, 'estimated_weight' => '1']],
        ]);
        TestCase::assertTrue(($created4['ok'] ?? false) === true, 'Pengajuan uji referensi ganda dibuat');
        $sub4 = (int) ($created4['submission_id'] ?? 0);
        $sub4Items = WasteSubmissionItem::bySubmission($sub4);
        $sub4ItemId = (int) ($sub4Items[0]['id'] ?? 0);
        $approve4 = $service->approve($sub4, $penerimaAId, [$sub4ItemId => '1'], '203.0.113.20');
        TestCase::assertTrue(($approve4['ok'] ?? false) === true, 'Pengajuan uji referensi ganda disetujui');
        $pdo->prepare(
            "INSERT INTO eco_point_transactions (user_id, penerima_id, amount, balance_after, type, reference_type, reference_id, description)
             VALUES (?, ?, 20, 47, 'deposit_reward', 'waste_submission', ?, 'Uji referensi ganda')"
        )->execute([$siswaId, $penerimaAId, $sub4]);
        $dupComplete = $service->complete($sub4, $penerimaAId, '203.0.113.20');
        TestCase::assertTrue(($dupComplete['ok'] ?? true) === false, 'Penyelesaian ditolak bila referensi koin sudah ada');
        TestCase::assertSame(27, CoinBalance::balance($siswaId, $penerimaAId), 'Koin di penerima A tidak berubah saat referensi ganda ditolak');
        TestCase::assertSame('approved', WasteSubmission::find($sub4)['status'] ?? null, 'Status pengajuan tetap approved saat referensi ganda ditolak');
        $pdo->prepare("DELETE FROM eco_point_transactions WHERE reference_type = 'waste_submission' AND reference_id = ? AND description = 'Uji referensi ganda'")->execute([$sub4]);

        // 13. Rollback: kegagalan setelah koin ditulis tidak mengubah saldo dan tidak meninggalkan buku besar.
        $created5 = $service->create($wargaId, 'masyarakat', [
            'receiver_id' => (string) $penerimaAId,
            'note' => 'Uji rollback',
            'items' => [['category_id' => (string) $catA, 'estimated_weight' => '1']],
        ]);
        TestCase::assertTrue(($created5['ok'] ?? false) === true, 'Pengajuan uji rollback dibuat');
        $sub5 = (int) ($created5['submission_id'] ?? 0);
        $sub5Items = WasteSubmissionItem::bySubmission($sub5);
        $approve5 = $service->approve($sub5, $penerimaAId, [(int) ($sub5Items[0]['id'] ?? 0) => '1'], '203.0.113.21');
        TestCase::assertTrue(($approve5['ok'] ?? false) === true, 'Pengajuan uji rollback disetujui');

        $rolledBack = false;
        try {
            Database::transaction(static function () use ($pdo, $sub5, $penerimaAId): void {
                $locked = WasteSubmission::findForUpdate($sub5);
                $items = WasteSubmissionItem::forUpdate($sub5);
                $award = PointService::awardSubmissionReward($pdo, (array) $locked, $items, $penerimaAId, '203.0.113.21');
                if (!($award['ok'] ?? false)) {
                    throw new RuntimeException('Pemberian koin gagal.');
                }
                throw new RuntimeException('Simulasi kegagalan setelah koin ditulis.');
            });
        } catch (RuntimeException $e) {
            $rolledBack = $e->getMessage() === 'Simulasi kegagalan setelah koin ditulis.';
        }
        TestCase::assertTrue($rolledBack, 'Transaksi rollback terjadi pada simulasi kegagalan');
        TestCase::assertSame(10, CoinBalance::balance($wargaId, $penerimaAId), 'Koin masyarakat tetap 10 setelah rollback');
        $ledgerStmt->execute([$sub5]);
        TestCase::assertSame(0, (int) $ledgerStmt->fetchColumn(), 'Tidak ada baris buku besar tersisa setelah rollback');
        TestCase::assertSame('approved', WasteSubmission::find($sub5)['status'] ?? null, 'Status pengajuan tetap approved setelah rollback');

        // 14. PointService hanya untuk pengguna dan guru.
        TestCase::assertTrue(PointService::isEligibleRole('guru'), 'Guru berhak menerima koin');
        TestCase::assertTrue(!PointService::isEligibleRole('admin'), 'Admin tidak berhak menerima koin');
        TestCase::assertTrue(!PointService::isEligibleRole('penerima'), 'Penerima tidak berhak menerima koin');
        $adminAward = Database::transaction(static function ($pdo) use ($adminId, $penerimaAId): array {
            return PointService::awardSubmissionReward($pdo, [
                'id' => 987654321,
                'user_id' => $adminId,
                'receiver_id' => $penerimaAId,
            ], [
                ['actual_weight' => '2.00', 'points_per_unit' => '5.00'],
            ], null, '203.0.113.22');
        });
        TestCase::assertTrue(($adminAward['ok'] ?? true) === false, 'PointService menolak deposit_reward untuk admin');

        // 15. Ringkasan, filter, dan daftar penerima.
        $summarySiswa = WasteSubmission::summaryForUser($siswaId);
        TestCase::assertSame(1, $summarySiswa['approved'], 'Ringkasan pengguna: 1 pengajuan approved (uji referensi ganda)');
        TestCase::assertSame(1, $summarySiswa['completed'], 'Ringkasan pengguna: 1 pengajuan completed');
        TestCase::assertSame(27, $summarySiswa['points_earned'], 'Ringkasan pengguna: koin diperoleh 27');
        $summaryWarga = WasteSubmission::summaryForUser($wargaId);
        TestCase::assertSame(10, $summaryWarga['points_earned'], 'Ringkasan masyarakat: koin diperoleh 10');
        $summaryPenerimaA = WasteSubmission::summaryForReceiver($penerimaAId);
        TestCase::assertSame(3, $summaryPenerimaA['completed'], 'Ringkasan penerima A: 3 setoran selesai (termasuk kategori tarif nol)');
        TestCase::assertSame(37, $summaryPenerimaA['points_earned'], 'Ringkasan penerima A: 37 koin diberikan');
        TestCase::assertSame(1, WasteSubmission::pendingCountForReceiver($penerimaAId), 'Penerima A punya 1 setoran menunggu (dari guru)');

        $adminList = WasteSubmission::paginateAdmin(['q' => $suffix, 'status' => 'completed'], 1, 50);
        $adminIds = array_map(static fn (array $r): int => (int) $r['id'], $adminList['items']);
        TestCase::assertTrue(in_array($sub1, $adminIds, true), 'Admin dapat mencari pengajuan completed');
        TestCase::assertTrue(!in_array($sub3, $adminIds, true), 'Filter status completed tidak memuat pengajuan rejected');
    } finally {
        if ($createdUserIds !== []) {
            $ph = implode(',', array_fill(0, count($createdUserIds), '?'));
            $pdo->prepare("DELETE FROM eco_point_transactions WHERE user_id IN ($ph) OR created_by IN ($ph) OR penerima_id IN ($ph)")
                ->execute(array_merge($createdUserIds, $createdUserIds, $createdUserIds));
            $pdo->prepare("DELETE FROM penerima_coin_balances WHERE user_id IN ($ph) OR penerima_id IN ($ph)")
                ->execute(array_merge($createdUserIds, $createdUserIds));
            $pdo->prepare("DELETE FROM waste_submissions WHERE user_id IN ($ph) OR receiver_id IN ($ph)")
                ->execute(array_merge($createdUserIds, $createdUserIds));
            $pdo->prepare("DELETE FROM audit_logs WHERE user_id IN ($ph)")->execute($createdUserIds);
            $pdo->prepare("DELETE FROM penerima_profiles WHERE user_id IN ($ph)")->execute($createdUserIds);
        }
        foreach ($createdBankIds as $bankId) {
            $pdo->prepare('DELETE FROM waste_bank_categories WHERE bank_id = ?')->execute([$bankId]);
        }
        foreach ($createdBankIds as $bankId) {
            $pdo->prepare('DELETE FROM waste_banks WHERE id = ?')->execute([$bankId]);
        }
        foreach ($createdCategoryIds as $categoryId) {
            $pdo->prepare('DELETE FROM waste_bank_categories WHERE category_id = ?')->execute([$categoryId]);
            $pdo->prepare('DELETE FROM waste_categories WHERE id = ?')->execute([$categoryId]);
        }
        foreach ($createdUserIds as $userId) {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        }
    }
});
