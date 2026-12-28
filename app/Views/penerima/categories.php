<?php
$old = $_SESSION['_old'] ?? [];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Kategori &amp; Tarif Koin</h1>
        <p class="text-secondary mb-0">Pilih kategori sampah yang Anda terima di <strong><?= e($bank['name']) ?></strong> dan tentukan koin per satuan.</p>
    </div>
    <a href="<?= e(url('/penerima/dashboard')) ?>" class="btn btn-outline-secondary btn-sm align-self-start align-self-md-center">Kembali</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="post" action="<?= e(url('/penerima/kategori')) ?>">
            <?= csrf_field() ?>
            <div class="table-responsive">
                <table class="table align-middle small mb-3">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Terima</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Satuan</th>
                        <th scope="col" class="text-end">Koin per satuan</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $row): ?>
                        <?php
                        $cid = (int) $row['category_id'];
                        $isActive = isset($row['mapping_id']) && (int) $row['bank_is_active'] === 1;
                        $rate = $row['bank_points'] !== null ? (string) $row['bank_points'] : (string) $row['default_points'];
                        if (is_array($old) && isset($old['categories'][$cid])) {
                            $isActive = (string) ($old['categories'][$cid]['active'] ?? '') === '1';
                            $rate = (string) ($old['categories'][$cid]['rate'] ?? $rate);
                        }
                        ?>
                        <tr>
                            <td>
                                <input class="form-check-input" type="checkbox" id="cat<?= e($cid) ?>"
                                       name="categories[<?= e($cid) ?>][active]" value="1" <?= $isActive ? 'checked' : '' ?>>
                            </td>
                            <td>
                                <label for="cat<?= e($cid) ?>" class="fw-semibold mb-0"><?= e($row['name']) ?></label>
                                <?php if ((int) $row['category_is_active'] !== 1): ?>
                                    <span class="badge text-bg-secondary ms-1">Nonaktif global</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($row['unit']) ?></td>
                            <td class="text-end" style="max-width: 180px;">
                                <input type="number" class="form-control form-control-sm ms-auto text-end"
                                       name="categories[<?= e($cid) ?>][rate]" min="0" max="100000" step="0.01"
                                       value="<?= e($rate) ?>" aria-label="Tarif koin <?= e($row['name']) ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="alert alert-light border small">
                Koin akhir = <strong>berat aktual &times; tarif koin per satuan</strong>. Tarif disalin ke pengajuan saat pengguna menyetor, jadi perubahan tarif tidak mengubah pengajuan lama.
            </div>
            <button type="submit" class="btn btn-success">Simpan Kategori &amp; Tarif</button>
        </form>
    </div>
</div>
