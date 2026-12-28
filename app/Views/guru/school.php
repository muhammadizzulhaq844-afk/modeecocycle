<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/guru/dashboard')) ?>">Dashboard Guru</a></li>
                <li class="breadcrumb-item active" aria-current="page">Data Sekolah</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0">Data Sekolah</h1>
    </div>
    <?php if ((int) $school['is_demo'] === 1): ?>
        <span class="badge text-bg-warning align-self-start px-3 py-2">Data Demo</span>
    <?php endif; ?>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Profil sekolah</h2>
            </div>
            <div class="card-body pt-2">
                <dl class="row mb-0 small">
                    <dt class="col-4 text-muted fw-normal">Nama</dt>
                    <dd class="col-8 fw-semibold"><?= e($school['name']) ?></dd>
                    <dt class="col-4 text-muted fw-normal">NPSN</dt>
                    <dd class="col-8"><?= e($school['npsn'] ?? '-') ?></dd>
                    <dt class="col-4 text-muted fw-normal">Alamat</dt>
                    <dd class="col-8"><?= e($school['address'] ?? '-') ?></dd>
                    <dt class="col-4 text-muted fw-normal">Telepon</dt>
                    <dd class="col-8"><?= e($school['phone'] ?? '-') ?></dd>
                    <dt class="col-4 text-muted fw-normal">Email</dt>
                    <dd class="col-8 text-break"><?= e($school['email'] ?? '-') ?></dd>
                    <dt class="col-4 text-muted fw-normal">Siswa aktif</dt>
                    <dd class="col-8"><?= e($studentCount) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Daftar kelas</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Nama kelas</th>
                        <th scope="col" class="text-end">Siswa aktif</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($classes === []): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">Belum ada kelas di sekolah ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($classes as $index => $class): ?>
                            <tr>
                                <td><?= e($index + 1) ?></td>
                                <td class="fw-semibold"><?= e($class['name']) ?></td>
                                <td class="text-end"><?= e($class['student_count']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white border-0 small text-muted">
                Halaman ini hanya dapat dibaca. Perubahan data sekolah dilakukan oleh Administrator.
            </div>
        </div>
    </div>
</div>
