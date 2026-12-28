<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h1 class="h4 fw-bold mb-1">Gabung Kuis dengan Kode</h1>
                <p class="text-secondary small mb-4">Masukkan kode kuis yang diberikan guru untuk membuka kuis tersebut.</p>

                <form method="post" action="<?= e(url('/quiz/join')) ?>" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-12">
                        <label for="code" class="form-label fw-semibold">Kode kuis <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg text-uppercase" id="code" name="code"
                               maxlength="12" required value="<?= old('code') ?>" placeholder="Contoh: A1B2C3" autocomplete="off">
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-success">Buka Kuis</button>
                        <a href="<?= e(url('/materials')) ?>" class="btn btn-outline-secondary">Lihat Edukasi Lingkungan</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
