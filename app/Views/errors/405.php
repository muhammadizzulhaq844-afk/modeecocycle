<section class="container py-5">
    <div class="text-center mx-auto error-wrap">
        <div class="error-code">405</div>
        <h1 class="h3 fw-bold mb-2">Metode tidak diizinkan</h1>
        <p class="text-secondary mb-4"><?= e($message) ?></p>
        <a class="btn btn-success px-4" href="<?= e(url('/')) ?>">Kembali ke beranda</a>
    </div>
</section>
