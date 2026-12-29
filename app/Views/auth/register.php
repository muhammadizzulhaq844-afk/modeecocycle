<section class="auth-register-bg py-5">
    <div class="container">
    <div class="row justify-content-center">
        <div class="col-12 col-md-10 col-lg-7">
            <div class="card border-0 shadow-sm auth-card-wide mx-auto">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-1">Daftar Akun Baru</h1>
                    <p class="text-muted small mb-4">Pilih jenis akun yang sesuai.</p>

                    <form method="post" action="<?= e(url('/register')) ?>">
                        <?= csrf_field() ?>
                        <?php
                        $oldRole = old('role_name', 'masyarakat');
                        $accountType = match ($oldRole) {
                            'guru', 'penerima' => 'penanggulangan',
                            'admin' => 'penerbit',
                            default => 'pengguna',
                        };
                        $subType = in_array($oldRole, ['guru', 'penerima'], true) ? $oldRole : 'guru';
                        ?>
                        <fieldset class="mb-3">
                            <legend class="form-label fw-semibold mb-2">Jenis akun <span class="text-danger">*</span></legend>

                            <div class="form-check border rounded-3 p-3 mb-2">
                                <input class="form-check-input" type="radio" name="account_type" id="typePengguna" value="pengguna" <?= $accountType === 'pengguna' ? 'checked' : '' ?> required>
                                <label class="form-check-label" for="typePengguna">
                                    <strong>Pengguna</strong>
                                    <span class="d-block small text-muted">Siapa saja (murid, mahasiswa, masyarakat). Dapat belajar, mengerjakan kuis, menyetor sampah, dan mengumpulkan koin.</span>
                                </label>
                            </div>

                            <div class="form-check border rounded-3 p-3 mb-2">
                                <input class="form-check-input" type="radio" name="account_type" id="typePenanggulangan" value="penanggulangan" <?= $accountType === 'penanggulangan' ? 'checked' : '' ?> required>
                                <label class="form-check-label" for="typePenanggulangan">
                                    <strong>Penanggulangan</strong>
                                    <span class="d-block small text-muted">Pilih peran di bawah ini.</span>
                                </label>
                                <div class="mt-2 ps-4 d-flex flex-column gap-1 <?= $accountType === 'penanggulangan' ? '' : 'd-none' ?>" id="penanggulanganSubOptions">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="penanggulangan_type" id="subGuru" value="guru" <?= $subType === 'guru' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="subGuru">Guru — membuat kuis dengan kode dan dapat menyetor sampah</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="penanggulangan_type" id="subPenerima" value="penerima" <?= $subType === 'penerima' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="subPenerima">Penerima setoran — menerima sampah dan memberi koin</label>
                                    </div>
                                </div>
                            </div>

                            <div class="form-check border rounded-3 p-3">
                                <input class="form-check-input" type="radio" name="account_type" id="typePenerbit" value="penerbit" <?= $accountType === 'penerbit' ? 'checked' : '' ?> required>
                                <label class="form-check-label" for="typePenerbit">
                                    <strong>Penerbit</strong>
                                    <span class="d-block small text-muted">Pengelola web. Dapat melihat semua data pengguna, penanggulangan, setoran, dan penarikan (hanya baca, tidak memberi koin).</span>
                                </label>
                            </div>
                        </fieldset>

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="name" class="form-label">Nama lengkap</label>
                                <input type="text" class="form-control" id="name" name="name" value="<?= old('name') ?>"
                                       required minlength="3" maxlength="100" autocomplete="name" autofocus>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= old('email') ?>"
                                       required maxlength="150" autocomplete="email">
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Nomor telepon <span class="text-muted fw-normal">(opsional)</span></label>
                                <input type="tel" class="form-control" id="phone" name="phone" value="<?= old('phone') ?>"
                                       maxlength="20" autocomplete="tel" placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="col-md-6">
                                <label for="password" class="form-label">Kata sandi</label>
                                <input type="password" class="form-control" id="password" name="password"
                                       required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="passwordHelp">
                                <div id="passwordHelp" class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label">Ulangi kata sandi</label>
                                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                                       required minlength="8" maxlength="72" autocomplete="new-password">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success btn-lg w-100 mt-4">Daftar</button>
                    </form>

                    <p class="text-center small text-muted mt-4 mb-0">
                        Sudah punya akun? <a href="<?= e(url('/login')) ?>" class="fw-semibold">Masuk di sini</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
    </div>
</section>
