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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100 bg-eco">
<nav class="navbar navbar-expand-lg navbar-light eco-navbar-bg border-bottom">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center py-1" href="<?= e(url('/')) ?>">
            <img src="<?= e(url('/assets/img/ecocycle-logo.png')) ?>" alt="ECOCYCLE" style="height:80px;width:auto;object-fit:contain;display:block;">
        </a>
        <div class="d-flex align-items-center" id="navGuest">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2 py-2 py-lg-0">
                <?php if (Auth::check()): ?>
                    <li class="nav-item">
                        <a class="btn btn-success btn-sm fw-semibold px-3" href="<?= e(url(dashboard_path((string) Auth::role()))) ?>">Dashboard</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link fw-semibold text-white" href="<?= e(url('/login')) ?>">Masuk</a></li>
                    <li class="nav-item">
                        <a class="btn btn-success btn-sm fw-semibold px-3" href="<?= e(url('/register')) ?>">Daftar</a>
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
