<?php
use App\Models\Withdrawal;

$statusLabels = Withdrawal::STATUS_LABELS;
$statusBadges = Withdrawal::STATUS_BADGES;
$bankCodes = Withdrawal::BANK_CODES;
$activeStatus = (string) ($filters['status'] ?? '');
$paginationBaseUrl = '/admin/withdrawals';
$paginationQuery = ['q' => (string) ($filters['q'] ?? ''), 'status' => $activeStatus];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Data Penarikan Koin</h1>
        <p class="text-secondary mb-0">Semua pengajuan penukaran koin menjadi uang. Hanya data; proses payout dilakukan penerima tujuan.</p>
    </div>
    <span class="badge text-bg-warning align-self-start align-self-md-center">Menunggu/siap ditransfer: <?= e($pendingCount) ?></span>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/withdrawals')) ?>" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label small fw-semibold">Cari</label>
                <input type="text" class="form-control" id="q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Nama, email, penerima, atau nomor rekening">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small fw-semibold">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Semua status</option>
                    <?php foreach ($statusLabels as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $activeStatus === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success w-100">Filter</button>
                <a href="<?= e(url('/admin/withdrawals')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
            <tr>
                <th scope="col">Tanggal</th>
                <th scope="col">Pengguna</th>
                <th scope="col">Penerima</th>
                <th scope="col" class="text-end">Koin</th>
                <th scope="col" class="text-end">Rupiah</th>
                <th scope="col">Tujuan</th>
                <th scope="col">Status</th>
            </tr>
            </thead>
            <tbody>
            <?php if (($withdrawals['items'] ?? []) === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan penarikan.</td></tr>
            <?php else: ?>
                <?php foreach ($withdrawals['items'] as $w): ?>
                    <?php $status = (string) $w['status']; ?>
                    <tr>
                        <td class="text-muted text-nowrap"><?= e(format_datetime($w['created_at'] ?? null)) ?><div>#<?= e($w['id']) ?></div></td>
                        <td>
                            <div class="fw-semibold"><?= e($w['user_name']) ?></div>
                            <div class="text-muted"><?= e($w['user_email']) ?></div>
                        </td>
                        <td><?= e($w['penerima_name']) ?></td>
                        <td class="text-end"><?= e($w['coins']) ?></td>
                        <td class="text-end fw-semibold text-nowrap">Rp<?= e(number_format((float) $w['amount_rupiah'], 0, ',', '.')) ?></td>
                        <td class="small"><?= e($bankCodes[(string) $w['bank_code']] ?? strtoupper((string) $w['bank_code'])) ?> <?= e($w['account_number']) ?></td>
                        <td>
                            <span class="badge <?= e($statusBadges[$status] ?? 'text-bg-light') ?>"><?= e($statusLabels[$status] ?? $status) ?></span>
                            <?php if ($status === 'paid'): ?>
                                <div class="small text-muted"><?= (int) ($w['paid_manually'] ?? 0) === 1 ? 'Transfer manual' : 'Midtrans' ?></div>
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
