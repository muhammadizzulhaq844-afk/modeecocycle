<?php
use App\Core\Auth;

$sidebarUser = Auth::user();
$sidebarRole = (string) ($sidebarUser['role_name'] ?? '');

$currentPath = isset($_GET['r']) && is_string($_GET['r']) && $_GET['r'] !== ''
    ? '/' . trim($_GET['r'], '/')
    : '/' . trim((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'), '/');

$isActive = static function (string $path, bool $prefix = false) use ($currentPath): bool {
    if ($prefix) {
        return $currentPath === $path || str_starts_with($currentPath, $path . '/');
    }
    return $currentPath === $path || str_ends_with($currentPath, $path);
};

$adminGroups = [
    [
        'id' => 'menuDashboard',
        'label' => 'Dashboard',
        'items' => [
            ['label' => 'Beranda', 'href' => url('/admin/dashboard'), 'path' => '/admin/dashboard', 'prefix' => false],
        ],
    ],
    [
        'id' => 'menuData',
        'label' => 'Data (hanya baca)',
        'items' => [
            ['label' => 'Pengguna', 'href' => url('/admin/users'), 'path' => '/admin/users', 'prefix' => true],
            ['label' => 'Penanggulangan (Penerima)', 'href' => url('/admin/penerima'), 'path' => '/admin/penerima', 'prefix' => true],
            ['label' => 'Setoran Sampah', 'href' => url('/admin/deposits'), 'path' => '/admin/deposits', 'prefix' => true],
            ['label' => 'Penarikan Koin', 'href' => url('/admin/withdrawals'), 'path' => '/admin/withdrawals', 'prefix' => true],
        ],
    ],
    [
        'id' => 'menuLaporan',
        'label' => 'Laporan & Sistem',
        'items' => [
            ['label' => 'Analitik Lingkungan', 'href' => url('/admin/analytics'), 'path' => '/admin/analytics', 'prefix' => true],
            ['label' => 'Laporan CSV', 'href' => url('/admin/reports'), 'path' => '/admin/reports', 'prefix' => true],
            ['label' => 'Audit Log', 'href' => url('/admin/audit-logs'), 'path' => '/admin/audit-logs', 'prefix' => true],
        ],
    ],
];

$simpleLinks = [];
if ($sidebarRole !== 'admin') {
    if ($sidebarRole === 'guru') {
        $simpleLinks[] = ['label' => 'Dashboard Guru', 'href' => url('/guru/dashboard'), 'path' => '/guru/dashboard', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Pengajuan Setoran', 'href' => url('/deposits'), 'path' => '/deposits', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Kuis Saya', 'href' => url('/guru/quizzes'), 'path' => '/guru/quizzes', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Koin & Tarik Koin', 'href' => url('/waste-bank'), 'path' => '/waste-bank', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Lokasi Penerima', 'href' => url('/waste-banks'), 'path' => '/waste-banks', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Setorin', 'href' => url('/receivers'), 'path' => '/receivers', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Gabung Kuis', 'href' => url('/quiz/join'), 'path' => '/quiz/join', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Pratinjau Edukasi', 'href' => url('/materials'), 'path' => '/materials', 'prefix' => true];
    } elseif ($sidebarRole === 'penerima') {
        $simpleLinks[] = ['label' => 'Dashboard Penerima', 'href' => url('/penerima/dashboard'), 'path' => '/penerima/dashboard', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Setoran Masuk', 'href' => url('/penerima/deposits'), 'path' => '/penerima/deposits', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Kategori & Tarif Koin', 'href' => url('/penerima/kategori'), 'path' => '/penerima/kategori', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Penarikan Koin', 'href' => url('/penerima/withdrawals'), 'path' => '/penerima/withdrawals', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Profil Penerima', 'href' => url('/penerima/profil'), 'path' => '/penerima/profil', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Daftar Penerima', 'href' => url('/receivers'), 'path' => '/receivers', 'prefix' => true];
    } else {
        $simpleLinks[] = ['label' => 'Dashboard', 'href' => url('/learner/dashboard'), 'path' => '/learner/dashboard', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Edukasi Lingkungan', 'href' => url('/materials'), 'path' => '/materials', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Gabung Kuis', 'href' => url('/quiz/join'), 'path' => '/quiz/join', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Progres Belajar', 'href' => url('/progress'), 'path' => '/progress', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Lokasi Penerima', 'href' => url('/waste-banks'), 'path' => '/waste-banks', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Setorin', 'href' => url('/receivers'), 'path' => '/receivers', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Pengajuan Setoran', 'href' => url('/deposits'), 'path' => '/deposits', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Bank Sampah Digital', 'href' => url('/waste-bank'), 'path' => '/waste-bank', 'prefix' => false];
    }
}

$chevron = '<svg class="sidebar-chevron" width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z" fill="currentColor"/></svg>';

$itemActive = static function (array $item) use ($isActive): bool {
    return $isActive($item['path'], $item['prefix']);
};
?>
<aside id="appSidebar" class="app-sidebar" aria-label="Menu navigasi">
    <div class="sidebar-inner">
        <div class="sidebar-head">
            <span class="text-uppercase small fw-semibold text-muted sidebar-heading">Menu</span>
            <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" data-sidebar-close aria-label="Tutup menu">Tutup</button>
        </div>

        <?php if ($sidebarRole === 'admin'): ?>
            <nav class="sidebar-nav" aria-label="Menu admin">
                <?php foreach ($adminGroups as $group): ?>
                    <?php
                    $groupActive = false;
                    foreach ($group['items'] as $item) {
                        if ($itemActive($item)) {
                            $groupActive = true;
                            break;
                        }
                    }
                    ?>
                    <div class="sidebar-group">
                        <button class="sidebar-group-toggle<?= $groupActive ? ' is-active-group' : '' ?>" type="button"
                                data-bs-toggle="collapse" data-bs-target="#<?= e($group['id']) ?>"
                                aria-expanded="<?= $groupActive ? 'true' : 'false' ?>" aria-controls="<?= e($group['id']) ?>">
                            <span><?= e($group['label']) ?></span>
                            <?= $chevron ?>
                        </button>
                        <div id="<?= e($group['id']) ?>" class="collapse<?= $groupActive ? ' show' : '' ?>">
                            <div class="sidebar-group-items">
                                <?php foreach ($group['items'] as $item): ?>
                                    <?php $active = $itemActive($item); ?>
                                    <a class="sidebar-link<?= $active ? ' active' : '' ?>"
                                       href="<?= e($item['href']) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                                        <span class="sidebar-indicator" aria-hidden="true"></span>
                                        <span><?= e($item['label']) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="sidebar-divider" aria-hidden="true"></div>
                <?php $previewActive = $isActive('/materials', true) || $isActive('/quizzes', true); ?>
                <a class="sidebar-link<?= $previewActive ? ' active' : '' ?>" href="<?= e(url('/materials')) ?>"<?= $previewActive ? ' aria-current="page"' : '' ?>>
                    <span class="sidebar-indicator" aria-hidden="true"></span>
                    <span>Pratinjau Edukasi</span>
                </a>
            </nav>
        <?php else: ?>
            <nav class="sidebar-nav" aria-label="Menu">
                <?php foreach ($simpleLinks as $link): ?>
                    <?php $active = $isActive($link['path'], $link['prefix']); ?>
                    <a class="sidebar-link<?= $active ? ' active' : '' ?>" href="<?= e($link['href']) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                        <span class="sidebar-indicator" aria-hidden="true"></span>
                        <span><?= e($link['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <div class="sidebar-divider" aria-hidden="true"></div>
        <?php $profileActive = $isActive('/profile', true); ?>
        <a class="sidebar-link<?= $profileActive ? ' active' : '' ?>" href="<?= e(url('/profile')) ?>"<?= $profileActive ? ' aria-current="page"' : '' ?>>
            <span class="sidebar-indicator" aria-hidden="true"></span>
            <span>Profil &amp; Kata Sandi</span>
        </a>
    </div>
</aside>
