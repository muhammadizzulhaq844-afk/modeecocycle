<?php
$isComplete = (int) ($profile['is_complete'] ?? 0) === 1;
$val = static function (string $key, string $default = '') use ($profile, $bank, $user): string {
    $old = $_SESSION['_old'] ?? [];
    if (is_array($old) && array_key_exists($key, $old)) {
        return e($old[$key]);
    }
    $map = [
        'name' => (string) ($user['name'] ?? ''),
        'wa_number' => (string) ($profile['wa_number'] ?? ($user['phone'] ?? '')),
        'ktp_number' => (string) ($profile['ktp_number'] ?? ''),
        'location_name' => (string) ($profile['location_name'] ?? ($bank['name'] ?? '')),
        'address' => (string) ($profile['address'] ?? ($bank['address'] ?? '')),
        'city' => (string) ($profile['city'] ?? ($bank['city'] ?? '')),
        'operating_hours' => (string) ($bank['operating_hours'] ?? ''),
        'description' => (string) ($bank['description'] ?? ''),
        'coin_rate' => (string) ($profile['coin_rate'] ?? '1'),
        'min_withdraw' => (string) ($profile['min_withdraw'] ?? '0'),
    ];
    return e($map[$key] ?? $default);
};
?>
<div class="row justify-content-center">
    <div class="col-12 col-lg-10">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1"><?= $isComplete ? 'Profil Penerima' : 'Lengkapi Data Penerima' ?></h1>
                <p class="text-secondary mb-0">Isi data diri, nomor WA, KTP, dan lokasi tempat Anda menerima setoran sampah.</p>
            </div>
            <?php if ($isComplete): ?>
                <a href="<?= e(url('/penerima/dashboard')) ?>" class="btn btn-outline-secondary btn-sm align-self-start align-self-md-center">Kembali ke Dashboard</a>
            <?php endif; ?>
        </div>

        <?php if (!$isComplete): ?>
            <div class="alert alert-info small">
                Data ini wajib diisi sebelum Anda dapat menerima setoran dan memberi koin kepada pengguna.
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form method="post" action="<?= e(url('/penerima/profil')) ?>" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold">Nama lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="100" required value="<?= $val('name') ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="wa_number" class="form-label fw-semibold">Nomor WA <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" id="wa_number" name="wa_number" maxlength="20" required value="<?= $val('wa_number') ?>" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="col-md-3">
                        <label for="ktp_number" class="form-label fw-semibold">Nomor KTP <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ktp_number" name="ktp_number" minlength="16" maxlength="16" required value="<?= $val('ktp_number') ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="location_name" class="form-label fw-semibold">Nama lokasi penerimaan sampah <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="location_name" name="location_name" maxlength="120" required value="<?= $val('location_name') ?>" placeholder="Contoh: Bank Sampah RW 05">
                    </div>
                    <div class="col-md-6">
                        <label for="address" class="form-label fw-semibold">Alamat lokasi <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="address" name="address" maxlength="255" required value="<?= $val('address') ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="city" class="form-label fw-semibold">Kota/Kabupaten</label>
                        <input type="text" class="form-control" id="city" name="city" maxlength="100" value="<?= $val('city') ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="operating_hours" class="form-label fw-semibold">Jam buka <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="text" class="form-control" id="operating_hours" name="operating_hours" maxlength="120" value="<?= $val('operating_hours') ?>" placeholder="Senin-Sabtu, 08.00-16.00">
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">Deskripsi promosi <span class="text-muted fw-normal">(opsional)</span></label>
                        <textarea class="form-control" id="description" name="description" rows="3" maxlength="500" placeholder="Ceritakan keunggulan lokasi penerimaan Anda untuk menarik penyetor."><?= $val('description') ?></textarea>
                        <div class="form-text">Ditampilkan pada Daftar Penerima agar penyetor tertarik menyetor ke lokasi Anda.</div>
                    </div>

                    <div class="col-md-6">
                        <label for="coin_rate" class="form-label fw-semibold">Kurs koin (1 koin = berapa rupiah) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="coin_rate" name="coin_rate" min="0.01" max="1000000" step="0.01" required value="<?= $val('coin_rate') ?>">
                        <div class="form-text">Dipakai saat penyetor menukar koin yang Anda berikan menjadi uang.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="min_withdraw" class="form-label fw-semibold">Minimal penarikan (koin)</label>
                        <input type="number" class="form-control" id="min_withdraw" name="min_withdraw" min="0" step="1" value="<?= $val('min_withdraw') ?>">
                    </div>

                    <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                        <button type="submit" class="btn btn-success">Simpan Profil</button>
                        <?php if ($isComplete): ?>
                            <a href="<?= e(url('/penerima/dashboard')) ?>" class="btn btn-outline-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
