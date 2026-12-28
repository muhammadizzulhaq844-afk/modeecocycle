<?php
use App\Core\Auth;

$appName = (string) config('app.name', 'ECOCYCLE');
$pageTitle = isset($title) && $title !== '' ? $title . ' - ' . $appName : $appName;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100 bg-eco">
<nav class="navbar navbar-expand-lg navbar-dark bg-eco-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="<?= e(url('/')) ?>">
            <span class="brand-mark">E</span>ECOCYCLE
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navGuest" aria-controls="navGuest" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navGuest">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2 py-2 py-lg-0">
                <?php if (Auth::check()): ?>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm fw-semibold px-3" href="<?= e(url(dashboard_path((string) Auth::role()))) ?>">Dashboard</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('/login')) ?>">Masuk</a></li>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm fw-semibold px-3" href="<?= e(url('/register')) ?>">Daftar</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="flex-grow-1">
    <?php $flashWrap = true; require BASE_PATH . '/app/Views/partials/flash.php'; ?>
    <?= $content ?>
</main>

<footer class="py-4 bg-white border-top">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-2 small text-muted">
        <span>&copy; <?= date('Y') ?> ECOCYCLE — Smart Waste Management &amp; Environmental Education Platform</span>
        <span>Traspac Competition 2027</span>
    </div>
</footer>

<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php unset($_SESSION['_old']); ?>
</body>
</html>
