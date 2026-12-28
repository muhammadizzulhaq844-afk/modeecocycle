<?php
$typeLabels = \App\Models\EcoPointTransaction::TYPE_LABELS;
$typeBadges = [
    'deposit_reward' => 'text-bg-success',
    'quiz_reward' => 'text-bg-info',
    'adjustment' => 'text-bg-warning',
    'withdrawal' => 'text-bg-danger',
    'withdrawal_refund' => 'text-bg-secondary',
];
$bankCodes = \App\Models\Withdrawal::BANK_CODES;
$paginationBaseUrl = '/waste-bank';
$paginationQuery = [];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Bank Sampah Digital</h1>
        <p class="text-secondary mb-0">Saldo koin per penerima, tarik koin menjadi uang, dan riwayat transaksi Anda.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-self-start align-self-md-center">
        <a href="<?= e(url('/waste-banks')) ?>" class="btn btn-outline-success btn-sm">Lokasi Penerima</a>
        <a href="<?= e(url('/deposits')) ?>" class="btn btn-outline-success btn-sm">Riwayat Pengajuan</a>
        <a href="<?= e(url('/deposits/create')) ?>" class="btn btn-success btn-sm">+ Ajukan Setoran</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100 bg-eco-dark text-white">
            <div class="card-body p-4">
                <div class="small text-uppercase fw-semibold opacity-75">Total koin Eco</div>
                <div class="display-5 fw-bold mt-1"><?= e($balance) ?></div>
                <div class="small opacity-75">Koin tercatat per penerima. Koin hanya dapat ditukar ke penerima asalnya.</div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="row g-3 h-100">
            <div class="col-sm-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small text-uppercase fw-semibold">Total koin masuk</div>
                        <div class="stat-number"><?= e($totalEarned) ?></div>
                        <div class="small text-muted">Dari buku besar koin</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small text-uppercase fw-semibold">Pengajuan selesai</div>
                        <div class="stat-number"><?= e($summary['completed'] ?? 0) ?></div>
                        <div class="small text-muted">Dari <?= e($summary['total'] ?? 0) ?> pengajuan</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small text-uppercase fw-semibold">Menunggu verifikasi</div>
                        <div class="stat-number"><?= e($summary['pending'] ?? 0) ?></div>
                        <div class="small text-muted"><?= e($summary['rejected'] ?? 0) ?> pengajuan ditolak</div>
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
                <h2 class="h6 fw-bold mb-0">Saldo Koin per Penerima</h2>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Penerima</th>
                        <th scope="col">Lokasi</th>
                        <th scope="col" class="text-end">Kurs</th>
                        <th scope="col" class="text-end">Min. Tarik</th>
                        <th scope="col" class="text-end">Koin</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($balances === []): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Belum ada koin. Koin masuk setelah pengajuan setoran diselesaikan penerima tujuan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($balances as $row): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($row['penerima_name']) ?></td>
                                <td class="text-muted"><?= e($row['location_name'] ?? '-') ?><?= ($row['city'] ?? '') !== '' ? ', ' . e($row['city']) : '' ?></td>
                                <td class="text-end text-nowrap">1 koin = Rp<?= e(number_format((float) ($row['coin_rate'] ?? 1), 2)) ?></td>
                                <td class="text-end"><?= e($row['min_withdraw'] ?? 0) ?></td>
                                <td class="text-end fw-bold text-success-emphasis"><?= e($row['balance']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5" id="tarik-koin">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Tarik Koin Menjadi Uang</h2>
            </div>
            <div class="card-body pt-2">
                <?php if ($balances === []): ?>
                    <p class="small text-muted mb-0">Form penarikan tersedia setelah Anda memiliki koin pada salah satu penerima.</p>
                <?php else: ?>
                    <form method="post" action="<?= e(url('/withdrawals')) ?>" class="row g-2 small">
                        <?= csrf_field() ?>
                        <div class="col-12">
                            <label for="wdPenerima" class="form-label fw-semibold">Penerima asal koin <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="wdPenerima" name="penerima_id" required>
                                <option value="">— Pilih penerima —</option>
                                <?php foreach ($balances as $row): ?>
                                    <option value="<?= e($row['penerima_id']) ?>" <?= old('penerima_id') === (string) $row['penerima_id'] ? 'selected' : '' ?>>
                                        <?= e($row['penerima_name']) ?> (saldo <?= e($row['balance']) ?> koin, min. <?= e($row['min_withdraw'] ?? 0) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="wdCoins" class="form-label fw-semibold">Jumlah koin <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-sm" id="wdCoins" name="coins" min="1" step="1" required value="<?= old('coins') ?>">
                        </div>
                        <div class="col-6">
                            <label for="wdBank" class="form-label fw-semibold">Tujuan dana <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="wdBank" name="bank_code" required>
                                <option value="">— Pilih —</option>
                                <?php foreach ($bankCodes as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= old('bank_code') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-7">
                            <label for="wdAccount" class="form-label fw-semibold">Nomor rekening/dompet <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="wdAccount" name="account_number" maxlength="30" required value="<?= old('account_number') ?>">
                        </div>
                        <div class="col-5">
                            <label for="wdName" class="form-label fw-semibold">Nama pemilik <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="wdName" name="account_name" maxlength="100" required value="<?= old('account_name') ?>">
                        </div>
                        <div class="col-12 form-text">
                            Koin langsung ditahan saat diajukan. Penerima akan menyetujui lalu mentransfer uang (via Midtrans atau transfer manual). Jika ditolak, koin dikembalikan.
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-success btn-sm">Ajukan Penarikan</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (($withdrawals['total'] ?? 0) > 0): ?>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-0 pt-4 d-flex justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold mb-0">Riwayat Penarikan Koin</h2>
        <span class="small text-muted">Total <?= e($withdrawals['total'] ?? 0) ?> pengajuan</span>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 small">
            <thead class="table-light">
            <tr>
                <th scope="col">Tanggal</th>
                <th scope="col">Penerima</th>
                <th scope="col" class="text-end">Koin</th>
                <th scope="col" class="text-end">Rupiah</th>
                <th scope="col">Tujuan</th>
                <th scope="col">Status</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach (($withdrawals['items'] ?? []) as $w): ?>
                <?php $status = (string) $w['status']; ?>
                <tr>
                    <td class="text-muted text-nowrap"><?= e(format_datetime($w['created_at'] ?? null)) ?><div>#<?= e($w['id']) ?></div></td>
                    <td><?= e($w['penerima_name']) ?></td>
                    <td class="text-end"><?= e($w['coins']) ?></td>
                    <td class="text-end fw-semibold">Rp<?= e(number_format((float) $w['amount_rupiah'], 0, ',', '.')) ?></td>
                    <td class="small"><?= e($bankCodes[(string) $w['bank_code']] ?? strtoupper((string) $w['bank_code'])) ?> <?= e($w['account_number']) ?></td>
                    <td>
                        <span class="badge <?= e(\App\Models\Withdrawal::STATUS_BADGES[$status] ?? 'text-bg-light') ?>">
                            <?= e(\App\Models\Withdrawal::statusLabel($status)) ?>
                        </span>
                        <?php if ($status === 'rejected' && !empty($w['rejection_reason'])): ?>
                            <div class="small text-danger mt-1"><?= e($w['rejection_reason']) ?></div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white border-0 pt-2 pb-3">
        <?php
        $pagination = $withdrawals;
        $paginationBaseUrl = '/waste-bank';
        $paginationQuery = [];
        require BASE_PATH . '/app/Views/partials/pagination.php';
        $paginationBaseUrl = '/waste-bank';
        $paginationQuery = [];
        ?>
    </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-0 pt-4 d-flex justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold mb-0">Riwayat Koin</h2>
        <span class="small text-muted">Total <?= e($pagination['total'] ?? 0) ?> transaksi</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
            <tr>
                <th scope="col">Tanggal</th>
                <th scope="col">Jenis</th>
                <th scope="col">Keterangan</th>
                <th scope="col" class="text-end">Jumlah</th>
                <th scope="col" class="text-end">Saldo setelah</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($transactions === []): ?>
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">
                        Belum ada transaksi koin. Koin akan muncul setelah pengajuan setoran Anda diselesaikan penerima.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($transactions as $trx): ?>
                    <?php
                    $amount = (int) $trx['amount'];
                    $type = (string) $trx['type'];
                    ?>
                    <tr>
                        <td class="text-muted text-nowrap"><?= e(format_datetime($trx['created_at'] ?? null)) ?></td>
                        <td>
                            <span class="badge <?= e($typeBadges[$type] ?? 'text-bg-light') ?>">
                                <?= e($typeLabels[$type] ?? ucfirst($type)) ?>
                            </span>
                        </td>
                        <td>
                            <?= e($trx['description']) ?>
                            <?php if (!empty($trx['penerima_name'])): ?>
                                <div class="small text-muted">Penerima: <?= e($trx['penerima_name']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end fw-semibold <?= $amount >= 0 ? 'text-success-emphasis' : 'text-danger' ?>">
                            <?= $amount >= 0 ? '+' : '' ?><?= e($amount) ?>
                        </td>
                        <td class="text-end"><?= e($trx['balance_after']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
    <div class="card-footer bg-white border-0 pt-2 pb-3">
        <?php require BASE_PATH . '/app/Views/partials/pagination.php'; ?>
    </div>
    <?php endif; ?>
</div>
