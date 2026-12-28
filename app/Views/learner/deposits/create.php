<?php
$selectedReceiverId = (string) old('receiver_id', old('bank_id', (string) ($selectedReceiverId ?? '')));
$categoriesByReceiverId = [];
foreach ($receiverOptions as $option) {
    $categoriesByReceiverId[(string) $option['id']] = $option['categories'];
}
$initialCategories = $categoriesByReceiverId[$selectedReceiverId] ?? [];
$hasReceivers = count($receiverOptions) > 0;
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Ajukan Setoran Sampah</h1>
        <p class="text-secondary mb-0">Pilih penerima tujuan, tambahkan kategori dan perkiraan berat. Penerima akan menimbang berat aktual sebelum koin Eco diberikan.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-self-start align-self-md-center">
        <a href="<?= e(url('/waste-banks')) ?>" class="btn btn-outline-success btn-sm">Lokasi Penerima</a>
        <a href="<?= e(url('/deposits')) ?>" class="btn btn-outline-secondary btn-sm">Riwayat</a>
    </div>
</div>

<?php if (!$hasReceivers): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <h2 class="h6 fw-bold mb-1">Belum ada penerima setoran aktif</h2>
            <p class="small mb-0">Belum ada penerima yang melengkapi profil dan lokasi penerimaan sampah. Silakan coba lagi nanti.</p>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="post" action="<?= e(url('/deposits')) ?>" enctype="multipart/form-data" id="submissionForm" class="row g-3">
                        <?= csrf_field() ?>

                        <div class="col-12">
                            <label for="bankSelect" class="form-label fw-semibold">Penerima setoran tujuan <span class="text-danger">*</span></label>
                            <select class="form-select" id="bankSelect" name="receiver_id" required>
                                <option value="">— Pilih penerima —</option>
                                <?php foreach ($receiverOptions as $option): ?>
                                    <option value="<?= e($option['id']) ?>"
                                            data-categories="<?= e(json_encode($option['categories'], JSON_UNESCAPED_UNICODE)) ?>"
                                            <?= $selectedReceiverId === (string) $option['id'] ? 'selected' : '' ?>>
                                        <?= e($option['name']) ?> — <?= e($option['location_name']) ?><?= $option['city'] !== '' ? ', ' . e($option['city']) : '' ?> (<?= e(count($option['categories'])) ?> kategori)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Koin dari setoran ini hanya tercatat pada penerima yang dipilih dan hanya dapat ditukar ke penerima tersebut.</div>
                            <div class="alert alert-warning small mt-2 mb-0 d-none" id="bankEmptyHint">
                                Penerima ini belum memiliki kategori aktif. Pilih penerima lain atau hubungi penerima tersebut.
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="form-label fw-semibold mb-0">Kategori &amp; perkiraan berat <span class="text-danger">*</span></span>
                                <span class="small text-muted">Item: <span id="itemCount"><?= e(count($oldItems)) ?>/10</span></span>
                            </div>
                            <div id="itemsContainer">
                                <?php $idx = 0; foreach ($oldItems as $oldItem): ?>
                                    <?php
                                    $selectedCat = (string) ($oldItem['category_id'] ?? '');
                                    $weight = (string) ($oldItem['estimated_weight'] ?? '');
                                    ?>
                                    <div class="item-row border rounded-3 p-3 mb-3">
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold item-category-label" for="itemCategory<?= e($idx) ?>">Kategori sampah <span class="text-danger">*</span></label>
                                                <select class="form-select item-category" id="itemCategory<?= e($idx) ?>" name="items[<?= e($idx) ?>][category_id]" required>
                                                    <option value="">— Pilih kategori —</option>
                                                    <?php foreach ($initialCategories as $cat): ?>
                                                        <option value="<?= e($cat['id']) ?>"<?= $selectedCat === (string) $cat['id'] ? ' selected' : '' ?>>
                                                            <?= e($cat['name']) ?> (<?= e(number_format((float) $cat['rate'], 2)) ?> koin/<?= e($cat['unit']) ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="form-text item-unit">Pilih kategori untuk melihat satuan.</div>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold item-weight-label" for="itemWeight<?= e($idx) ?>">Perkiraan berat/jumlah <span class="text-danger">*</span></label>
                                                <input type="number" class="form-control item-weight" id="itemWeight<?= e($idx) ?>" name="items[<?= e($idx) ?>][estimated_weight]"
                                                       min="0.01" max="1000" step="0.01" required value="<?= e($weight) ?>" placeholder="Contoh: 2.5">
                                            </div>
                                            <div class="col-md-2 d-grid">
                                                <button type="button" class="btn btn-outline-danger btn-sm remove-item">Hapus</button>
                                            </div>
                                        </div>
                                    </div>
                                <?php $idx++; endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-outline-success btn-sm" id="addItemButton">+ Tambah Kategori</button>
                            <div class="form-text">Maksimal 10 kategori per pengajuan. Setiap kategori hanya boleh dipilih sekali.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Estimasi koin</label>
                            <div class="border rounded-3 bg-light px-3 py-2 d-flex align-items-baseline gap-2">
                                <span class="fs-4 fw-bold text-success-emphasis" id="depositEstimate">0</span>
                                <span class="small text-muted">koin (estimasi dari perkiraan berat)</span>
                            </div>
                            <div class="form-text">Koin akhir dihitung dari berat aktual hasil penimbangan penerima.</div>
                        </div>

                        <div class="col-12">
                            <label for="depositNote" class="form-label fw-semibold">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                            <textarea class="form-control" id="depositNote" name="note" rows="3" maxlength="255"
                                      placeholder="Contoh: botol plastik bersih sudah dipilah"><?= old('note') ?></textarea>
                        </div>

                        <div class="col-12">
                            <label for="depositPhoto" class="form-label fw-semibold">Foto bukti <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="file" class="form-control" id="depositPhoto" name="photo" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">Format JPG, PNG, atau WEBP. Ukuran maksimal 2 MB.</div>
                        </div>

                        <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                            <button type="submit" class="btn btn-success" id="submitSubmission">Kirim Pengajuan</button>
                            <a href="<?= e(url('/deposits')) ?>" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>

                    <template id="itemRowTemplate">
                        <div class="item-row border rounded-3 p-3 mb-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold item-category-label">Kategori sampah <span class="text-danger">*</span></label>
                                    <select class="form-select item-category" required>
                                        <option value="">— Pilih kategori —</option>
                                    </select>
                                    <div class="form-text item-unit">Pilih kategori untuk melihat satuan.</div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold item-weight-label">Perkiraan berat/jumlah <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control item-weight" min="0.01" max="1000" step="0.01" required placeholder="Contoh: 2.5">
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="button" class="btn btn-outline-danger btn-sm remove-item">Hapus</button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">Alur Pengajuan Setoran</h2>
                    <ol class="small text-secondary ps-3 mb-4">
                        <li class="mb-2">Pilih penerima tujuan dan tambahkan kategori beserta perkiraan berat.</li>
                        <li class="mb-2">Kirim pengajuan. Status menjadi <strong>Menunggu Verifikasi</strong>.</li>
                        <li class="mb-2">Penerima memeriksa dan memasukkan <strong>berat aktual</strong> hasil penimbangan. Status menjadi <strong>Disetujui</strong>.</li>
                        <li class="mb-2">Penerima menyelesaikan pengajuan. Status menjadi <strong>Selesai</strong> dan koin masuk ke saldo Anda pada penerima tersebut.</li>
                        <li>Jika ditolak, alasan penolakan tampil pada detail pengajuan dan tidak ada koin.</li>
                    </ol>
                    <div class="alert alert-success small mb-0">
                        Koin dihitung dari <strong>berat aktual &times; tarif koin kategori</strong> yang berlaku saat pengajuan dibuat.
                        Tarif disalin saat pengajuan dibuat (snapshot), sehingga perubahan tarif berikutnya tidak mengubah pengajuan lama.
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
