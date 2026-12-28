<?php
$user = $profileUser;
$roleName = (string) ($user['role_name'] ?? '');
$roleLabels = [
    'admin' => 'Administrator',
    'guru' => 'Guru',
    'siswa' => 'Siswa',
    'masyarakat' => 'Masyarakat',
];
$roleLabel = $roleLabels[$roleName] ?? ucfirst($roleName);
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Profil Saya</h1>
        <p class="text-secondary mb-0">Kelola informasi pribadi dan keamanan kata sandi akun Anda.</p>
    </div>
    <span class="badge text-bg-success align-self-start align-self-md-center px-3 py-2"><?= e($roleLabel) ?></span>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Informasi akun</h2>
            </div>
            <div class="card-body pt-2">
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted fw-normal">Nama</dt>
                    <dd class="col-7 fw-semibold"><?= e($user['name'] ?? '-') ?></dd>

                    <dt class="col-5 text-muted fw-normal">Email</dt>
                    <dd class="col-7 text-break"><?= e($user['email'] ?? '-') ?></dd>

                    <dt class="col-5 text-muted fw-normal">Role</dt>
                    <dd class="col-7">
                        <span class="badge text-bg-success"><?= e($roleLabel) ?></span>
                        <?php if ((int) ($user['is_demo'] ?? 0) === 1): ?>
                            <span class="badge text-bg-warning ms-1">Demo</span>
                        <?php endif; ?>
                    </dd>

                    <?php if (($user['school_name'] ?? null) !== null): ?>
                        <dt class="col-5 text-muted fw-normal">Sekolah</dt>
                        <dd class="col-7"><?= e($user['school_name']) ?></dd>
                    <?php endif; ?>

                    <?php if (($user['class_name'] ?? null) !== null): ?>
                        <dt class="col-5 text-muted fw-normal">Kelas</dt>
                        <dd class="col-7"><?= e($user['class_name']) ?></dd>
                    <?php endif; ?>

                    <dt class="col-5 text-muted fw-normal">Status akun</dt>
                    <dd class="col-7">
                        <?php if ((int) ($user['is_active'] ?? 0) === 1): ?>
                            <span class="badge text-bg-success">Aktif</span>
                        <?php else: ?>
                            <span class="badge text-bg-danger">Nonaktif</span>
                        <?php endif; ?>
                    </dd>

                    <dt class="col-5 text-muted fw-normal">Terdaftar</dt>
                    <dd class="col-7"><?= e(format_datetime($user['created_at'] ?? null)) ?></dd>

                    <dt class="col-5 text-muted fw-normal">Terakhir masuk</dt>
                    <dd class="col-7"><?= e(format_datetime($user['last_login_at'] ?? null)) ?></dd>
                </dl>

                <hr class="my-3">
                <p class="small text-muted mb-0">
                    Perubahan role, email, sekolah, kelas, atau status akun hanya dapat dilakukan oleh Administrator.
                </p>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Ubah informasi profil</h2>
            </div>
            <div class="card-body">
                <form method="post" action="<?= e(url('/profile')) ?>">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="profileName" class="form-label">Nama lengkap</label>
                            <input type="text" class="form-control" id="profileName" name="name"
                                   value="<?= old('name', $user['name'] ?? '') ?>"
                                   required minlength="3" maxlength="100" autocomplete="name">
                        </div>
                        <div class="col-md-6">
                            <label for="profileEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="profileEmail"
                                   value="<?= e($user['email'] ?? '') ?>" disabled readonly>
                            <div class="form-text">Email tidak dapat diubah sendiri.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="profilePhone" class="form-label">Nomor telepon <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="tel" class="form-control" id="profilePhone" name="phone"
                                   value="<?= old('phone', $user['phone'] ?? '') ?>"
                                   maxlength="20" autocomplete="tel" placeholder="08xxxxxxxxxx">
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-success">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm" id="kata-sandi">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Ganti kata sandi</h2>
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    Setelah kata sandi diganti, seluruh sesi Anda di perangkat atau browser lain akan otomatis berakhir.
                </p>
                <form method="post" action="<?= e(url('/profile/password')) ?>">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="currentPassword" class="form-label">Kata sandi saat ini</label>
                            <input type="password" class="form-control" id="currentPassword" name="current_password"
                                   required maxlength="72" autocomplete="current-password">
                        </div>
                        <div class="col-md-6">
                            <label for="newPassword" class="form-label">Kata sandi baru</label>
                            <input type="password" class="form-control" id="newPassword" name="password"
                                   required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="newPassHelp">
                            <div id="newPassHelp" class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="confirmPassword" class="form-label">Ulangi kata sandi baru</label>
                            <input type="password" class="form-control" id="confirmPassword" name="password_confirmation"
                                   required minlength="8" maxlength="72" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-outline-success">Perbarui Kata Sandi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
