<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Progres Belajar Siswa</h1>
        <p class="text-secondary mb-0">
            <?= $school !== null ? 'Data siswa di ' . e($school['name']) . ' (baca saja).' : 'Pantau progres materi dan hasil kuis siswa.' ?>
        </p>
    </div>
    <?php if ($school !== null && (int) ($school['is_demo'] ?? 0) === 1): ?>
        <span class="badge text-bg-warning align-self-start px-3 py-2">Data Demo</span>
    <?php endif; ?>
</div>

<?php if ($school === null): ?>
    <div class="alert alert-warning shadow-sm">
        Akun Anda belum terhubung ke sekolah mana pun. Hubungi Administrator untuk menghubungkan akun Anda.
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="get" action="<?= e(url('/guru/students')) ?>" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label for="stQ" class="form-label small text-muted mb-1">Cari nama atau email siswa</label>
                    <input type="search" class="form-control" id="stQ" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Cari siswa...">
                </div>
                <div class="col-md-4">
                    <label for="stClass" class="form-label small text-muted mb-1">Filter kelas</label>
                    <select class="form-select" id="stClass" name="class_id">
                        <option value="">Semua kelas</option>
                        <?php foreach ($classes as $cls): ?>
                            <option value="<?= e($cls['id']) ?>"<?= ($filters['class_id'] ?? '') === (string) $cls['id'] ? ' selected' : '' ?>>
                                <?= e($cls['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-success flex-grow-1">Filter</button>
                    <a href="<?= e(url('/guru/students')) ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th scope="col">Siswa</th>
                    <th scope="col">Kelas</th>
                    <th scope="col" style="min-width: 170px;">Progres Materi</th>
                    <th scope="col" class="text-center">Percobaan Kuis</th>
                    <th scope="col" class="text-end">Rata-rata Nilai</th>
                    <th scope="col" class="text-end">Saldo Poin</th>
                    <th scope="col" class="text-end">Detail</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($students === []): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada siswa di sekolah Anda yang sesuai filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($students as $st): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold">
                                    <?= e($st['name']) ?>
                                    <?php if ((int) ($st['is_demo'] ?? 0) === 1): ?>
                                        <span class="badge text-bg-warning ms-1">Demo</span>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted"><?= e($st['email']) ?></div>
                            </td>
                            <td class="small"><?= e($st['class_name'] ?? '-') ?></td>
                            <td>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span><?= e($st['completed_modules']) ?>/<?= e($st['total_modules']) ?></span>
                                    <strong><?= e(number_format((float) $st['progress_pct'], 0)) ?>%</strong>
                                </div>
                                <div class="progress" style="height: 0.45rem;">
                                    <div class="progress-bar bg-success" style="width: <?= e($st['progress_pct']) ?>%;"></div>
                                </div>
                            </td>
                            <td class="text-center"><?= e($st['quiz_attempts']) ?></td>
                            <td class="text-end fw-semibold"><?= e(number_format((float) $st['avg_score'], 1)) ?>%</td>
                            <td class="text-end fw-semibold text-success-emphasis"><?= e($st['eco_points_balance'] ?? 0) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('/guru/students/' . (int) $st['id'])) ?>" class="btn btn-outline-success btn-sm">Lihat</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-0 small text-muted">
            Halaman ini hanya dapat dibaca dan dibatasi pada siswa di sekolah Anda sendiri.
        </div>
    </div>
<?php endif; ?>
