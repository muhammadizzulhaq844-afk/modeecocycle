<?php
$paginationBaseUrl = '/admin/penerima';
$paginationQuery = ['q' => (string) ($filters['q'] ?? '')];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Data Penanggulangan (Penerima)</h1>
        <p class="text-secondary mb-0">Data seluruh penerima setoran. Penerbit hanya melihat data dan tidak memberikan koin.</p>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/penerima')) ?>" class="row g-2 align-items-end">
            <div class="col-md-9">
                <label for="q" class="form-label small fw-semibold">Cari</label>
                <input type="text" class="form-control" id="q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Nama, email, lokasi, atau NIK">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success w-100">Cari</button>
                <a href="<?= e(url('/admin/penerima')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
            <tr>
                <th scope="col">Nama</th>
                <th scope="col">Lokasi Penerimaan</th>
                <th scope="col">No. WA</th>
                <th scope="col" class="text-end">Kurs</th>
                <th scope="col" class="text-end">Setoran Selesai</th>
                <th scope="col" class="text-end">Koin Diberikan</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (($penerima['items'] ?? []) === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data penerima.</td></tr>
            <?php else: ?>
                <?php foreach ($penerima['items'] as $row): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($row['name']) ?></div>
                            <div class="text-muted"><?= e($row['email']) ?></div>
                        </td>
                        <td>
                            <div><?= e($row['location_name'] ?? '-') ?></div>
                            <div class="text-muted"><?= e($row['bank_name'] ?? '-') ?></div>
                        </td>
                        <td><?= e($row['wa_number'] ?? '-') ?></td>
                        <td class="text-end text-nowrap">1 : Rp<?= e(number_format((float) ($row['coin_rate'] ?? 1), 2)) ?></td>
                        <td class="text-end"><?= e($row['completed_count'] ?? 0) ?></td>
                        <td class="text-end"><?= e($row['coins_given'] ?? 0) ?></td>
                        <td>
                            <span class="badge <?= (int) $row['is_complete'] === 1 ? 'text-bg-success' : 'text-bg-warning' ?>">
                                <?= (int) $row['is_complete'] === 1 ? 'Lengkap' : 'Belum lengkap' ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="<?= e(url('/admin/penerima/' . (int) $row['user_id'])) ?>" class="btn btn-outline-success btn-sm">Detail</a>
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
