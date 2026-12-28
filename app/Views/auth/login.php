<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5">
            <div class="card border-0 shadow-sm auth-card mx-auto">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-1">Masuk ke ECOCYCLE</h1>
                    <p class="text-muted small mb-4">Gunakan email dan kata sandi akun Anda.</p>

                    <form method="post" action="<?= e(url('/login')) ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control form-control-lg" id="email" name="email"
                                   value="<?= old('email') ?>" required maxlength="150" autocomplete="email" autofocus>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Kata sandi</label>
                            <input type="password" class="form-control form-control-lg" id="password" name="password"
                                   required maxlength="72" autocomplete="current-password">
                        </div>
                        <button type="submit" class="btn btn-success btn-lg w-100">Masuk</button>
                    </form>

                    <p class="text-center small text-muted mt-4 mb-2">
                        Belum punya akun? <a href="<?= e(url('/register')) ?>" class="fw-semibold">Daftar di sini</a>
                    </p>
                    <p class="text-center small text-muted mb-0">
                        Lupa kata sandi? Hubungi Admin sekolah untuk mereset kata sandi akun Anda.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
