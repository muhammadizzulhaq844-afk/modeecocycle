<?php
use App\Core\Auth;

$appName = (string) config('app.name', 'ECOCYCLE');
$pageTitle = isset($title) && $title !== '' ? $title . ' - ' . $appName : $appName;
$layoutUser = Auth::user();
$layoutName = trim((string) ($layoutUser['name'] ?? ''));
$layoutEmail = (string) ($layoutUser['email'] ?? '');

$initialSource = $layoutName !== '' ? $layoutName : $layoutEmail;
$nameParts = preg_split('/\s+/u', $initialSource) ?: [];
$layoutInitials = '';
foreach ($nameParts as $part) {
    if ($part === '') {
        continue;
    }
    $layoutInitials .= mb_strtoupper(mb_substr($part, 0, 1));
    if (mb_strlen($layoutInitials) >= 2) {
        break;
    }
}
if ($layoutInitials === '') {
    $layoutInitials = 'E';
}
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
<body class="bg-eco">
<div class="app-top">
    <nav class="navbar navbar-dark bg-eco-dark shadow-sm sticky-top app-topbar">
        <div class="container-fluid px-3 px-lg-4 gap-2">
            <button class="btn btn-topbar-toggle" type="button" id="sidebarToggle"
                    aria-controls="appSidebar" aria-expanded="true" aria-label="Buka atau ciutkan menu">
                <svg width="20" height="20" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                    <path fill="currentColor" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/>
                </svg>
            </button>
            <a class="navbar-brand fw-bold d-flex align-items-center mb-0" href="<?= e(url('/dashboard')) ?>">
                <span class="brand-mark">E</span>ECOCYCLE
            </a>
            <div class="ms-auto d-flex align-items-center">
                <div class="dropdown">
                    <button class="btn user-menu-toggle dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun">
                        <span class="user-avatar" aria-hidden="true"><?= e($layoutInitials) ?></span>
                        <span class="user-name d-none d-sm-inline"><?= e($layoutName !== '' ? $layoutName : 'Akun') ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm user-dropdown">
                        <li>
                            <div class="dropdown-header small">
                                <span class="d-block text-muted">Masuk sebagai</span>
                                <span class="d-block text-truncate user-dropdown-email"><?= e($layoutEmail) ?></span>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e(url('/profile')) ?>">Profil Saya</a></li>
                        <li><a class="dropdown-item" href="<?= e(url('/profile')) ?>#kata-sandi">Pengaturan Akun</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= e(url('/logout')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item text-danger">Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
</div>

<div class="app-shell" id="appShell">
    <?php require BASE_PATH . '/app/Views/partials/sidebar.php'; ?>
    <div class="sidebar-backdrop" id="sidebarBackdrop" data-sidebar-close></div>

    <main class="app-main">
        <div class="app-content">
            <?php $flashWrap = false; require BASE_PATH . '/app/Views/partials/flash.php'; ?>
            <?= $content ?>
        </div>
        <footer class="app-footer border-top bg-white">
            <div class="small text-muted d-flex flex-column flex-md-row justify-content-between gap-1">
                <span>&copy; <?= date('Y') ?> ECOCYCLE</span>
                <span>Smart Waste Management &amp; Environmental Education Platform</span>
            </div>
        </footer>
    </main>
</div>

<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (isset($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $scriptPath): ?>
        <script src="<?= e(asset((string) $scriptPath)) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
<?php unset($_SESSION['_old']); ?>
</body>
</html>
