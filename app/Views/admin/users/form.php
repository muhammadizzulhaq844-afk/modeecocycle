<?php
$isEdit = ($mode ?? 'create') === 'edit';
$actionUrl = $isEdit ? url('/admin/users/' . (int) $target['id']) : url('/admin/users');
$selectedRoleId = (string) ($target['role_id'] ?? '');
$selectedSchoolId = (string) ($target['school_id'] ?? '');
$selectedClassId = (string) ($target['class_id'] ?? '');
$selectedActive = (string) ($target['is_active'] ?? '1');

$oldRoleId = old('role_id', $selectedRoleId);
$oldSchoolId = old('school_id', $selectedSchoolId);
$oldClassId = old('class_id', $selectedClassId);
$oldActive = old('is_active', $selectedActive);
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/admin/users')) ?>">Manajemen Pengguna</a></li>
                <?php if ($isEdit): ?>
                    <li class="breadcrumb-item"><a href="<?= e(url('/admin/users/' . (int) $target['id'])) ?>">Detail</a></li>
                <?php endif; ?>
                <li class="breadcrumb-item active" aria-current="page"><?= $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna' ?></li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0"><?= $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna' ?></h1>
    </div>
    <a href="<?= e($isEdit ? url('/admin/users/' . (int) $target['id']) : url('/admin/users')) ?>" class="btn btn-outline-secondary btn-sm align-self-start">
        Kembali
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Data akun</h2>
            </div>
            <div class="card-body">
                <form method="post" action="<?= e($actionUrl) ?>">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="userName" class="form-label">Nama lengkap</label>
                            <input type="text" class="form-control" id="userName" name="name"
                                   value="<?= old('name', $target['name'] ?? '') ?>"
                                   required minlength="3" maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label for="userEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="userEmail" name="email"
                                   value="<?= old('email', $target['email'] ?? '') ?>"
                                   required maxlength="150">
                        </div>
                        <div class="col-md-6">
                            <label for="userPhone" class="form-label">Nomor telepon <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="tel" class="form-control" id="userPhone" name="phone"
                                   value="<?= old('phone', $target['phone'] ?? '') ?>"
                                   maxlength="20" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-md-6">
                            <label for="userRoleSelect" class="form-label">Role</label>
                            <select class="form-select" id="userRoleSelect" name="role_id" required>
                                <option value="">-- Pilih role --</option>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= e($role['id']) ?>"
                                            data-role-name="<?= e($role['name']) ?>"
                                            <?= $oldRoleId === (string) $role['id'] ? ' selected' : '' ?>>
                                        <?= e($role['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($isSelf): ?>
                                <div class="form-text">Anda tidak dapat menurunkan role akun Anda sendiri.</div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6" id="schoolFieldGroup">
                            <label for="userSchoolSelect" class="form-label">Sekolah <span class="text-muted fw-normal">(guru/siswa)</span></label>
                            <select class="form-select" id="userSchoolSelect" name="school_id">
                                <option value="">-- Tidak terhubung sekolah --</option>
                                <?php foreach ($schools as $school): ?>
                                    <option value="<?= e($school['id']) ?>"<?= $oldSchoolId === (string) $school['id'] ? ' selected' : '' ?>>
                                        <?= e($school['name']) ?><?= (int) $school['is_demo'] === 1 ? ' (Demo)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6" id="classFieldGroup">
                            <label for="userClassSelect" class="form-label">Kelas <span class="text-muted fw-normal">(khusus siswa)</span></label>
                            <select class="form-select" id="userClassSelect" name="class_id">
                                <option value="">-- Pilih kelas --</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?= e($class['id']) ?>"
                                            data-school-id="<?= e($class['school_id']) ?>"
                                            <?= $oldClassId === (string) $class['id'] ? ' selected' : '' ?>>
                                        <?= e($class['name']) ?> (<?= e($class['school_name']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Kelas harus berasal dari sekolah yang sama.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="userActiveSelect" class="form-label">Status akun</label>
                            <select class="form-select" id="userActiveSelect" name="is_active" required>
                                <option value="1"<?= $oldActive === '1' ? ' selected' : '' ?>>Aktif</option>
                                <option value="0"<?= $oldActive === '0' ? ' selected' : '' ?>>Nonaktif</option>
                            </select>
                            <?php if ($isSelf): ?>
                                <div class="form-text">Anda tidak dapat menonaktifkan akun Anda sendiri.</div>
                            <?php endif; ?>
                        </div>

                        <?php if (!$isEdit): ?>
                            <div class="col-12"><hr class="my-1"></div>
                            <div class="col-md-6">
                                <label for="userPassword" class="form-label">Kata sandi awal</label>
                                <input type="password" class="form-control" id="userPassword" name="password"
                                       required minlength="8" maxlength="72" autocomplete="new-password">
                                <div class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="userPasswordConfirmation" class="form-label">Ulangi kata sandi</label>
                                <input type="password" class="form-control" id="userPasswordConfirmation" name="password_confirmation"
                                       required minlength="8" maxlength="72" autocomplete="new-password">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-success"><?= $isEdit ? 'Simpan Perubahan' : 'Buat Pengguna' ?></button>
                        <a href="<?= e(url('/admin/users')) ?>" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if ($isEdit): ?>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-4">
                    <h2 class="h6 fw-bold mb-0">Reset kata sandi</h2>
                </div>
                <div class="card-body">
                    <?php if ($isSelf): ?>
                        <p class="small text-muted mb-3">
                            Untuk keamanan, kata sandi akun Anda sendiri tidak dapat direset di sini.
                            Gunakan halaman Profil untuk mengganti kata sandi dengan verifikasi kata sandi lama.
                        </p>
                        <a href="<?= e(url('/profile')) ?>" class="btn btn-outline-success btn-sm">Buka Profil Saya</a>
                    <?php else: ?>
                        <p class="small text-muted">
                            Menetapkan kata sandi sementara baru akan langsung menaikkan <code>session_version</code>
                            sehingga seluruh sesi lama pengguna tidak berlaku.
                        </p>
                        <form method="post" action="<?= e(url('/admin/users/' . (int) $target['id'] . '/reset-password')) ?>"
                              data-confirm="Reset kata sandi untuk <?= e($target['name']) ?>? Semua sesi lama pengguna akan diakhiri.">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="resetPassword" class="form-label">Kata sandi baru</label>
                                <input type="password" class="form-control" id="resetPassword" name="password"
                                       required minlength="8" maxlength="72" autocomplete="new-password">
                                <div class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div>
                            </div>
                            <div class="mb-3">
                                <label for="resetPasswordConfirmation" class="form-label">Ulangi kata sandi baru</label>
                                <input type="password" class="form-control" id="resetPasswordConfirmation" name="password_confirmation"
                                       required minlength="8" maxlength="72" autocomplete="new-password">
                            </div>
                            <button type="submit" class="btn btn-outline-danger w-100">Reset Kata Sandi</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
