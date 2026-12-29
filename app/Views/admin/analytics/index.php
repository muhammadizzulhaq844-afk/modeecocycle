<?php
$maxQuantityByUnit = [];
foreach ($wasteByCategory as $row) {
    $unit = (string) $row['unit'];
    $maxQuantityByUnit[$unit] = max($maxQuantityByUnit[$unit] ?? 0.0, (float) $row['total_quantity']);
}
$maxTrendPoints = 0;
foreach ($monthlyTrend as $row) {
    $maxTrendPoints = max($maxTrendPoints, (int) $row['total_points']);
}
$fromLabel = date('d M Y', strtotime($from));
$toLabel = date('d M Y', strtotime($to));
$learning = $learningCompletion;
$quiz = $quizStats;

// Kategori terbanyak berdasarkan total tercatat (semua satuan digabung secara informatif per kategori).
$topCategory = null;
foreach ($wasteByCategory as $row) {
    if ($topCategory === null || (float) $row['total_quantity'] > (float) $topCategory['total_quantity']) {
        $topCategory = $row;
    }
}
$totalWeightAll = 0.0;
foreach ($wasteByCategory as $row) {
    if ((string) $row['unit'] === 'kg') {
        $totalWeightAll += (float) $row['total_quantity'];
    }
}
?>
<div class="eco-hero-banner mb-4">
    <div class="row align-items-center g-3">
        <div class="col-md-8">
            <span class="badge hero-badge rounded-pill px-3 py-2 mb-2">Data Nyata &bull; Setoran Terverifikasi</span>
            <h1 class="h3 fw-bold mb-1">Analitik Lingkungan</h1>
            <p class="text-secondary mb-0">
                Ringkasan dampak nyata dari setoran sampah terverifikasi, pembelajaran, dan kuis. Periode
                <strong><?= e($fromLabel) ?></strong> sampai <strong><?= e($toLabel) ?></strong>.
            </p>
        </div>
        <div class="col-md-4 d-none d-md-flex justify-content-end">
            <img src="<?= e(asset('images/02_kota_hijau.png')) ?>" alt="Ilustrasi kota hijau berkelanjutan" class="eco-hero-illustration" loading="eager">
        </div>
    </div>
</div>

<?php if ($includeDemo): ?>
    <div class="alert alert-warning shadow-sm d-flex align-items-center gap-2" role="alert">
        <span class="badge text-bg-warning">Data Demo</span>
        <span>Angka di halaman ini <strong>termasuk data demo</strong>. Hilangkan centang "Termasuk data demo" untuk melihat data nyata saja.</span>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/analytics')) ?>" class="row g-2 align-items-end">
            <div class="col-sm-6 col-md-3">
                <label for="anFrom" class="form-label small text-muted mb-1">Dari tanggal</label>
                <input type="date" class="form-control" id="anFrom" name="from" value="<?= e($from) ?>">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="anTo" class="form-label small text-muted mb-1">Sampai tanggal</label>
                <input type="date" class="form-control" id="anTo" name="to" value="<?= e($to) ?>">
            </div>
            <div class="col-md-3">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" value="1" id="anDemo" name="include_demo"<?= $includeDemo ? ' checked' : '' ?>>
                    <label class="form-check-label small" for="anDemo">Termasuk data demo</label>
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Terapkan</button>
                <a href="<?= e(url('/admin/analytics')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3 col-xl-2">
        <div class="admin-kpi-tile">
            <div class="text-muted small text-uppercase fw-semibold">Pengguna aktif</div>
            <div class="fs-4 fw-bold text-success-emphasis"><?= e($summary['active_users']) ?></div>
            <div class="small text-muted"><?= $includeDemo ? 'Termasuk demo' : 'Tanpa akun demo' ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
        <div class="admin-kpi-tile">
            <div class="text-muted small text-uppercase fw-semibold">Setoran selesai</div>
            <div class="fs-4 fw-bold text-success-emphasis"><?= e($summary['approved_deposits']) ?></div>
            <div class="small text-muted">Pada periode ini</div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
        <div class="admin-kpi-tile">
            <div class="text-muted small text-uppercase fw-semibold">Poin diberikan</div>
            <div class="fs-4 fw-bold text-success-emphasis"><?= e($summary['total_points']) ?></div>
            <div class="small text-muted">Dari pengajuan selesai</div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
        <div class="admin-kpi-tile">
            <div class="text-muted small text-uppercase fw-semibold">Menunggu verifikasi</div>
            <div class="fs-4 fw-bold text-success-emphasis"><?= e($summary['pending_deposits']) ?></div>
            <div class="small text-muted">Belum diproses admin</div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
        <div class="admin-kpi-tile">
            <div class="text-muted small text-uppercase fw-semibold">Materi terbit</div>
            <div class="fs-4 fw-bold text-success-emphasis"><?= e($summary['published_modules']) ?></div>
            <div class="small text-muted">Modul pembelajaran</div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
        <div class="admin-kpi-tile">
            <div class="text-muted small text-uppercase fw-semibold">Kuis terbit</div>
            <div class="fs-4 fw-bold text-success-emphasis"><?= e($summary['published_quizzes']) ?></div>
            <div class="small text-muted">Kuis aktif</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-3">
                <h2 class="h6 fw-bold mb-0">Dampak Lingkungan</h2>
                <div class="small text-muted">Berdasarkan setoran sampah terverifikasi pada periode ini. Tidak ada klaim emisi/pohon tanpa metode pengukuran.</div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="admin-kpi-tile">
                            <div class="text-muted small text-uppercase fw-semibold">Total berat sampah</div>
                            <div class="fs-4 fw-bold text-success-emphasis"><?= e(number_format($totalWeightAll, 2)) ?> kg</div>
                            <div class="small text-muted">Kategori bersatuan kg</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="admin-kpi-tile">
                            <div class="text-muted small text-uppercase fw-semibold">Setoran selesai</div>
                            <div class="fs-4 fw-bold text-success-emphasis"><?= e($summary['approved_deposits']) ?></div>
                            <div class="small text-muted">Pengajuan terverifikasi</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="admin-kpi-tile">
                            <div class="text-muted small text-uppercase fw-semibold">Kategori terbanyak</div>
                            <div class="fs-5 fw-bold text-success-emphasis"><?= e($topCategory['category_name'] ?? '-') ?></div>
                            <div class="small text-muted">
                                <?= $topCategory !== null ? e(number_format((float) $topCategory['total_quantity'], 2)) . ' ' . e($topCategory['unit']) : 'Belum ada data' ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="admin-kpi-tile">
                            <div class="text-muted small text-uppercase fw-semibold">Tren kontribusi</div>
                            <div class="fs-4 fw-bold text-success-emphasis"><?= e(count($monthlyTrend)) ?> bulan</div>
                            <div class="small text-muted">Bulan dengan setoran selesai</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Sampah Terverifikasi per Kategori</h2>
                <div class="small text-muted">Jumlah tidak digabung antar satuan berbeda (kg, item, liter).</div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle small mb-0">
                        <thead class="table-light">
                        <tr>
                            <th scope="col">Kategori</th>
                            <th scope="col" style="min-width: 160px;">Total sampah</th>
                            <th scope="col" class="text-end">Setoran</th>
                            <th scope="col" class="text-end">Poin</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($wasteByCategory === []): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada data setoran terverifikasi pada periode ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($wasteByCategory as $row): ?>
                                <?php
                                $maxQty = $maxQuantityByUnit[(string) $row['unit']] ?? 0.0;
                                $pct = $maxQty > 0 ? ((float) $row['total_quantity'] / $maxQty) * 100 : 0;
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($row['category_name']) ?></div>
                                        <div class="text-muted">Satuan: <?= e($row['unit']) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= e(number_format((float) $row['total_quantity'], 2)) ?> <?= e($row['unit']) ?></div>
                                        <div class="progress mt-1" style="height: 0.4rem;">
                                            <div class="progress-bar bg-success" style="width: <?= e(round($pct, 1)) ?>%;"></div>
                                        </div>
                                    </td>
                                    <td class="text-end"><?= e($row['deposit_count']) ?></td>
                                    <td class="text-end fw-semibold text-success-emphasis"><?= e($row['total_points']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Tren Bulanan Setoran Disetujui</h2>
                <div class="small text-muted">Jumlah setoran dan total poin per bulan pada periode ini.</div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle small mb-0">
                        <thead class="table-light">
                        <tr>
                            <th scope="col">Bulan</th>
                            <th scope="col" class="text-end">Setoran</th>
                            <th scope="col" class="text-end">Poin</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($monthlyTrend === []): ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">Belum ada data tren pada periode ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($monthlyTrend as $row): ?>
                                <?php
                                $monthLabel = date('M Y', strtotime((string) $row['month'] . '-01'));
                                $pct = $maxTrendPoints > 0 ? ((int) $row['total_points'] / $maxTrendPoints) * 100 : 0;
                                ?>
                                <tr>
                                    <td class="fw-semibold text-nowrap"><?= e($monthLabel) ?></td>
                                    <td class="text-end"><?= e($row['deposit_count']) ?></td>
                                    <td class="text-end" style="min-width: 110px;">
                                        <div class="fw-semibold"><?= e($row['total_points']) ?></div>
                                        <div class="progress mt-1" style="height: 0.35rem;">
                                            <div class="progress-bar bg-success" style="width: <?= e(round($pct, 1)) ?>%;"></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-0">Total Sampah per Bank Sampah (Penerima)</h2>
                    <div class="small text-muted">Menampilkan total berat sampah (kg) yang benar-benar telah selesai diverifikasi penerima pada periode ini.</div>
                </div>
                <span class="badge text-bg-success px-3 py-2 align-self-start align-self-sm-center">Total: <?= e(number_format($totalWeightAll, 2)) ?> kg</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle small mb-0">
                        <thead class="table-light">
                        <tr>
                            <th scope="col">Bank Sampah</th>
                            <th scope="col">Kota</th>
                            <th scope="col" class="text-end">Setoran</th>
                            <th scope="col" class="text-end">Penyetor</th>
                            <th scope="col" class="text-end">Berat (kg)</th>
                            <th scope="col" class="text-end">Poin</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (($bankPerformance ?? []) === []): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada data performa bank pada periode ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php
                            $maxBankWeight = 0.0;
                            foreach ($bankPerformance as $bp) {
                                $maxBankWeight = max($maxBankWeight, (float) $bp['total_weight_kg']);
                            }
                            ?>
                            <?php foreach ($bankPerformance as $bp): ?>
                                <?php
                                $pct = $maxBankWeight > 0 ? ((float) $bp['total_weight_kg'] / $maxBankWeight) * 100 : 0;
                                ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($bp['bank_name']) ?></td>
                                    <td><?= e($bp['city'] ?: '-') ?></td>
                                    <td class="text-end"><?= e($bp['deposit_count']) ?></td>
                                    <td class="text-end"><?= e($bp['depositor_count']) ?></td>
                                    <td style="min-width: 150px;">
                                        <div class="fw-semibold"><?= e(number_format((float) $bp['total_weight_kg'], 2)) ?></div>
                                        <div class="progress mt-1" style="height: 0.35rem;">
                                            <div class="progress-bar bg-success" style="width: <?= e(round($pct, 1)) ?>%;"></div>
                                        </div>
                                    </td>
                                    <td class="text-end fw-semibold text-success-emphasis"><?= e($bp['total_points']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Kontributor Teratas</h2>
                <div class="small text-muted">Diurutkan dari total poin setoran yang disetujui pada periode ini.</div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle small mb-0">
                        <thead class="table-light">
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Pengguna</th>
                            <th scope="col" class="text-end">Setoran</th>
                            <th scope="col" class="text-end">Total poin</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($topContributors === []): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada kontributor pada periode ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($topContributors as $idx => $row): ?>
                                <tr>
                                    <td class="text-muted"><?= e($idx + 1) ?></td>
                                    <td>
                                        <div class="fw-semibold">
                                            <?= e($row['name']) ?>
                                            <?php if ((int) ($row['is_demo'] ?? 0) === 1): ?>
                                                <span class="badge text-bg-warning ms-1">Demo</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted text-break"><?= e($row['email']) ?> &bull; <?= e($row['role_name']) ?></div>
                                    </td>
                                    <td class="text-end"><?= e($row['deposit_count']) ?></td>
                                    <td class="text-end fw-semibold text-success-emphasis"><?= e($row['total_points']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="row g-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 pt-4">
                        <h2 class="h6 fw-bold mb-0">Penyelesaian Materi</h2>
                        <div class="small text-muted">Materi terbit yang diselesaikan pengguna aktif siswa/masyarakat.</div>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between small mb-1">
                            <span><?= e($learning['completed']) ?> materi selesai</span>
                            <strong><?= e(number_format((float) $learning['percentage'], 1)) ?>%</strong>
                        </div>
                        <div class="progress mb-3" style="height: 0.65rem;">
                            <div class="progress-bar bg-success" style="width: <?= e(min(100, (float) $learning['percentage'])) ?>%;"></div>
                        </div>
                        <div class="small text-muted">
                            <?= e($learning['completed']) ?> penyelesaian dari
                            <?= e($learning['active_learners']) ?> pengguna aktif &times;
                            <?= e($learning['total_modules']) ?> materi terbit pada periode ini.
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 pt-4">
                        <h2 class="h6 fw-bold mb-0">Rata-rata Skor Kuis</h2>
                        <div class="small text-muted">Hanya attempt siswa dan masyarakat; pratinjau admin/guru tidak dihitung.</div>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                            <div class="fs-2 fw-bold text-success-emphasis"><?= e(number_format((float) $quiz['avg_score'], 1)) ?>%</div>
                            <div class="small text-muted">
                                <div><?= e($quiz['total_attempts']) ?> attempt dikirim</div>
                                <div><?= e($quiz['passed_attempts']) ?> lulus (<?= e(number_format((float) $quiz['pass_rate'], 1)) ?>%)</div>
                            </div>
                        </div>
                        <?php if ($quiz['total_attempts'] === 0): ?>
                            <div class="small text-muted">Belum ada attempt kuis pada periode ini.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
