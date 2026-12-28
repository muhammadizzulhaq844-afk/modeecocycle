<?php
$fromLabel = date('d M Y', strtotime($from));
$toLabel = date('d M Y', strtotime($to));
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Laporan CSV</h1>
        <p class="text-secondary mb-0">
            Unduh laporan dari data nyata ECOCYCLE. Periode
            <strong><?= e($fromLabel) ?></strong> sampai <strong><?= e($toLabel) ?></strong>.
        </p>
    </div>
    <a href="<?= e(url('/admin/analytics')) ?>" class="btn btn-outline-secondary btn-sm align-self-start align-self-md-center">Kembali ke Analitik</a>
</div>

<?php if ($includeDemo): ?>
    <div class="alert alert-warning shadow-sm d-flex align-items-center gap-2" role="alert">
        <span class="badge text-bg-warning">Data Demo</span>
        <span>Laporan <strong>termasuk data demo</strong>. Hilangkan centang untuk data nyata saja.</span>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/reports')) ?>" class="row g-2 align-items-end">
            <div class="col-sm-6 col-md-3">
                <label for="rpFrom" class="form-label small text-muted mb-1">Dari tanggal</label>
                <input type="date" class="form-control" id="rpFrom" name="from" value="<?= e($from) ?>">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="rpTo" class="form-label small text-muted mb-1">Sampai tanggal</label>
                <input type="date" class="form-control" id="rpTo" name="to" value="<?= e($to) ?>">
            </div>
            <div class="col-md-3">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" value="1" id="rpDemo" name="include_demo"<?= $includeDemo ? ' checked' : '' ?>>
                    <label class="form-check-label small" for="rpDemo">Termasuk data demo</label>
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Terapkan</button>
                <a href="<?= e(url('/admin/reports')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
    <?php
    $icons = [
        'deposits' => 'bi-receipt',
        'categories' => 'bi-tags',
        'users' => 'bi-people',
        'points' => 'bi-coin',
    ];
    foreach ($types as $key => $label):
        $qs = http_build_query(['type' => $key, 'from' => $from, 'to' => $to, 'include_demo' => $includeDemo ? '1' : '0']);
        $href = url('/admin/reports/export') . '?' . $qs;
    ?>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <div class="text-muted small text-uppercase fw-semibold mb-2"><?= e($label) ?></div>
                    <p class="small text-muted flex-grow-1 mb-3">Unduh rekap dalam format CSV (UTF-8, siap Excel).</p>
                    <a href="<?= e($href) ?>" class="btn btn-success btn-sm">
                        <i class="bi bi-download me-1"></i>Unduh CSV
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm mt-4">
    <div class="card-body small text-muted">
        Laporan hanya memuat pengajuan berstatus <strong>selesai</strong>. Tidak mengekspor email, nomor telepon, hash kata sandi, atau token. Data demo dikecualikan secara default.
    </div>
</div>
