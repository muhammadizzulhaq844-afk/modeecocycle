<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/guru/students')) ?>">Progres Siswa</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($student['name']) ?></li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0"><?= e($student['name']) ?></h1>
        <div class="small text-muted">
            <?= e($student['school_name'] ?? '-') ?> • Kelas: <?= e($student['class_name'] ?? '-') ?> • <?= e($student['email']) ?>
        </div>
    </div>
    <a href="<?= e(url('/guru/students')) ?>" class="btn btn-outline-secondary btn-sm align-self-start">Kembali</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted">Materi Selesai</div>
                <div class="stat-number"><?= e($summary['completed']) ?>/<?= e($summary['total_modules']) ?></div>
                <div class="small text-muted"><?= e(number_format((float) $summary['percentage'], 0)) ?>% selesai</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted">Percobaan Kuis</div>
                <div class="stat-number"><?= e($quizSummary['total_attempts']) ?></div>
                <div class="small text-muted"><?= e($quizSummary['passed_attempts']) ?> lulus</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted">Rata-rata Nilai Kuis</div>
                <div class="stat-number"><?= e(number_format((float) $quizSummary['avg_score'], 1)) ?>%</div>
                <div class="small text-muted">Tertinggi: <?= e(number_format((float) $quizSummary['best_score'], 0)) ?>%</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted">Saldo Poin Eco</div>
                <div class="stat-number"><?= e($student['eco_points_balance'] ?? 0) ?></div>
                <div class="small text-muted">
                    <?= e($depositSummary['completed'] ?? 0) ?> setoran selesai &bull; <?= e($depositSummary['pending'] ?? 0) ?> menunggu
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Progres per Materi</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Materi</th>
                        <th scope="col">Kategori</th>
                        <th scope="col" class="text-end">Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($modules as $mod): ?>
                        <?php $st = (string) ($mod['status'] ?? ''); ?>
                        <tr>
                            <td class="fw-semibold"><?= e($mod['title']) ?></td>
                            <td><span class="badge text-bg-light border"><?= e($mod['category']) ?></span></td>
                            <td class="text-end">
                                <?php if ($st === 'completed'): ?>
                                    <span class="badge text-bg-success">Selesai</span>
                                <?php elseif ($st === 'in_progress'): ?>
                                    <span class="badge text-bg-warning">Dibaca</span>
                                <?php else: ?>
                                    <span class="badge text-bg-light text-muted">Belum mulai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Riwayat Kuis Siswa</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Kuis</th>
                        <th scope="col" class="text-end">Nilai</th>
                        <th scope="col" class="text-end">Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($history === []): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">Siswa belum mengerjakan kuis.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history as $item): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($item['quiz_title']) ?></div>
                                    <div class="text-muted"><?= e(format_datetime($item['submitted_at'] ?? null)) ?></div>
                                </td>
                                <td class="text-end fw-semibold"><?= e(number_format((float) $item['score'], 0)) ?>%</td>
                                <td class="text-end">
                                    <span class="badge <?= (int) $item['passed'] === 1 ? 'text-bg-success' : 'text-bg-danger' ?>">
                                        <?= (int) $item['passed'] === 1 ? 'Lulus' : 'Belum' ?>
                                    </span>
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

<div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white border-0 pt-4 d-flex justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold mb-0">Riwayat Pengajuan Setoran</h2>
        <span class="small text-muted">Baca saja &bull; total <?= e($depositSummary['total'] ?? 0) ?> pengajuan</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
            <tr>
                <th scope="col">Tanggal</th>
                <th scope="col">Bank Sampah</th>
                <th scope="col" class="text-center">Item</th>
                <th scope="col" class="text-end">Poin</th>
                <th scope="col">Status</th>
                <th scope="col">Catatan / Alasan</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($deposits === []): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Siswa belum pernah mengajukan setoran sampah.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($deposits as $dep): ?>
                    <?php
                    $st = (string) $dep['status'];
                    $badge = ['pending' => 'text-bg-warning', 'approved' => 'text-bg-info', 'completed' => 'text-bg-success', 'rejected' => 'text-bg-danger'][$st] ?? 'text-bg-light';
                    $label = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'completed' => 'Selesai', 'rejected' => 'Ditolak'][$st] ?? ucfirst($st);
                    ?>
                    <tr>
                        <td class="text-muted text-nowrap"><?= e(format_datetime($dep['created_at'] ?? null)) ?></td>
                        <td><?= e($dep['bank_name']) ?></td>
                        <td class="text-center"><?= e($dep['item_count'] ?? 0) ?> kategori</td>
                        <td class="text-end fw-semibold"><?= $st === 'completed' ? '+' . e($dep['points_awarded']) : '0' ?></td>
                        <td><span class="badge <?= e($badge) ?>"><?= e($label) ?></span></td>
                        <td class="text-muted">
                            <?php if ($st === 'rejected'): ?>
                                <span class="text-danger"><?= e($dep['rejection_reason'] ?? '-') ?></span>
                            <?php else: ?>
                                <?= e(($dep['note'] ?? '') !== '' ? $dep['note'] : '-') ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
