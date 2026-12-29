<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-10 col-xl-9">
            <div class="card border-0 auth-split-card mx-auto">
                <div class="row g-0">
                    <div class="col-md-6 auth-split-visual d-none d-md-flex flex-column justify-content-center align-items-center text-center p-4 p-lg-5">
                        <img src="<?= e(asset('images/09_bumi_dan_daun.png')) ?>" alt="Ilustrasi bumi dan daun ECOCYCLE" class="img-fluid mb-3" style="max-height:220px;object-fit:contain;" loading="eager">
                        <h2 class="h4 fw-bold mb-2">ECOCYCLE</h2>
                        <p class="small opacity-75 mb-0">Learn. Sort. Act. — Belajar lingkungan, kelola sampah terpilah, dan kumpulkan Eco Points.</p>
                    </div>
                    <div class="col-md-6 bg-white">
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
        </div>
    </div>
</section>
