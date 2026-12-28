<?php
use App\Models\Withdrawal;

$statusLabels = Withdrawal::STATUS_LABELS;
$statusBadges = Withdrawal::STATUS_BADGES;
$bankCodes = Withdrawal::BANK_CODES;
$activeStatus = (string) ($filters['status'] ?? '');
$paginationBaseUrl = '/penerima/withdrawals';
$paginationQuery = ['status' => $activeStatus];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Penarikan Koin</h1>
        <p class="text-secondary mb-0">Setujui penukaran koin menjadi uang. Dana dikirim ke rekening/dompet tujuan melalui Midtrans atau transfer manual.</p>
    </div>
    <a href="<?= e(url('/penerima/dashboard')) ?>" class="btn btn-outline-secondary btn-sm align-self-start align-self-md-center">Kembali</a>
</div>

<?php if (!$midtransReady): ?>
    <div class="alert alert-warning small">
        Midtrans Iris belum dikonfigurasi (isi <code>MIDTRANS_IRIS_API_KEY</code> di <code>.env</code>). Untuk sementara, transfer uang secara manual lalu tekan <strong>Tandai Sudah Transfer</strong>.
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="<?= e(url('/penerima/withdrawals')) ?>" class="btn btn-sm <?= $activeStatus === '' ? 'btn-success' : 'btn-outline-success' ?> rounded-pill px-3">Semua</a>
    <?php foreach ($statusLabels as $key => $label): ?>
        <a href="<?= e(url('/penerima/withdrawals?status=' . urlencode($key))) ?>" class="btn btn-sm <?= $activeStatus === $key ? 'btn-success' : 'btn-outline-success' ?> rounded-pill px-3"><?= e($label) ?></a>
    <?php endforeach; ?>
    <span class="badge text-bg-light border align-self-center">Menunggu/siap ditransfer: <?= e($pendingCount) ?></span>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
            <tr>
                <th scope="col">Tanggal</th>
                <th scope="col">Pengguna</th>
                <th scope="col" class="text-end">Koin</th>
                <th scope="col" class="text-end">Rupiah</th>
                <th scope="col">Tujuan Transfer</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (($withdrawals['items'] ?? []) === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan penarikan koin.</td></tr>
            <?php else: ?>
                <?php foreach ($withdrawals['items'] as $w): ?>
                    <?php
                    $status = (string) $w['status'];
                    $canProcess = in_array($status, ['pending', 'processing'], true);
                    ?>
                    <tr>
                        <td class="text-muted text-nowrap"><?= e(format_datetime($w['created_at'] ?? null)) ?><div>#<?= e($w['id']) ?></div></td>
                        <td>
                            <div class="fw-semibold"><?= e($w['user_name']) ?></div>
                            <div class="text-muted"><?= e($w['user_email']) ?></div>
                        </td>
                        <td class="text-end"><?= e($w['coins']) ?></td>
                        <td class="text-end fw-semibold text-nowrap">Rp<?= e(number_format((float) $w['amount_rupiah'], 0, ',', '.')) ?></td>
                        <td class="small">
                            <?= e($bankCodes[(string) $w['bank_code']] ?? strtoupper((string) $w['bank_code'])) ?>
                            <div><?= e($w['account_number']) ?> a.n. <?= e($w['account_name']) ?></div>
                        </td>
                        <td>
                            <span class="badge <?= e($statusBadges[$status] ?? 'text-bg-light') ?>"><?= e($statusLabels[$status] ?? $status) ?></span>
                            <?php if ($status === 'paid'): ?>
                                <div class="small text-muted mt-1">
                                    <?= (int) ($w['paid_manually'] ?? 0) === 1 ? 'Transfer manual' : 'Midtrans' ?>
                                    <?= !empty($w['reference_id']) ? ' • ' . e($w['reference_id']) : '' ?>
                                </div>
                            <?php elseif ($status === 'rejected' && !empty($w['rejection_reason'])): ?>
                                <div class="small text-danger mt-1"><?= e($w['rejection_reason']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end" style="min-width: 190px;">
                            <?php if ($canProcess): ?>
                                <div class="d-flex flex-column gap-1 align-items-stretch">
                                    <?php if ($status === 'pending'): ?>
                                        <form method="post" action="<?= e(url('/penerima/withdrawals/' . (int) $w['id'] . '/approve')) ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-success btn-sm w-100"><?= $midtransReady ? 'Setujui &amp; Bayar via Midtrans' : 'Setujui' ?></button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="<?= e(url('/penerima/withdrawals/' . (int) $w['id'] . '/manual-paid')) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-success btn-sm w-100">Tandai Sudah Transfer</button>
                                    </form>
                                    <form method="post" action="<?= e(url('/penerima/withdrawals/' . (int) $w['id'] . '/reject')) ?>" class="d-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input type="text" class="form-control form-control-sm" name="reason" minlength="5" maxlength="255" required placeholder="Alasan tolak">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Tolak</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">Selesai <?= e(format_datetime($w['reviewed_at'] ?? null)) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white border-0 pt-2 pb-3">
        <?php require BASE_PATH . '/app/Views/partials/pagination.php'; ?>
    </div>
</div>
