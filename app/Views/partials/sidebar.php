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

$lucide = static function (string $name): string {
    $paths = [
        'house' => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'recycle' => '<path d="M7 19H4.815a1.83 1.83 0 0 1-1.57-.881 1.785 1.785 0 0 1-.004-1.784L7.196 9.5"/><path d="M11 19h8.2a1.8 1.8 0 0 0 1.55-.89l.04-.07a1.8 1.8 0 0 0 0-1.8L17 9.5"/><path d="m14 16-3 3 3 3"/><path d="M8.293 13.596 7.196 9.5 3.1 10.598"/><path d="m9.344 5.811 1.093-1.892A1.83 1.83 0 0 1 11.985 3a1.784 1.784 0 0 1 1.546.888l3.943 6.843"/><path d="m13.378 9.633 4.096 1.098 1.097-4.096"/>',
        'package-check' => '<path d="m16 16 2 2 4-4"/><path d="M21 10V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l2-1.14"/><path d="m7.5 4.27 9 5.15"/><polyline points="3.29 7 12 12 20.71 7"/><line x1="12" x2="12" y1="22" y2="12"/>',
        'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'chart-no-axes-combined' => '<path d="M12 16v5"/><path d="M16 14v7"/><path d="M20 10v11"/><path d="m22 3-8.646 8.646a.5.5 0 0 1-.708 0L9.354 8.354a.5.5 0 0 0-.707 0L2 15"/><path d="M4 18v3"/><path d="M8 14v7"/>',
        'file-spreadsheet' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h2"/><path d="M14 13h2"/><path d="M8 17h2"/><path d="M14 17h2"/>',
        'clipboard-list' => '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/>',
        'book-open' => '<path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/>',
        'user-round-cog' => '<path d="M2 21a8 8 0 0 1 10.434-7.62"/><circle cx="10" cy="8" r="5"/><circle cx="18" cy="18" r="3"/><path d="m19.5 14.3-.4.9"/><path d="m16.9 20.8-.4.9"/><path d="m21.7 19.5-.9-.4"/><path d="m15.2 16.9-.9-.4"/><path d="m21.7 16.5-.9.4"/><path d="m15.2 19.1-.9.4"/><path d="m19.5 21.7-.4-.9"/><path d="m16.9 15.2-.4-.9"/>',
        'map-pin' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
    ];
    $body = $paths[$name] ?? '';
    return '<svg class="sidebar-icon" xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
};

$adminGroups = [
    [
        'id' => 'menuDashboard',
        'label' => 'Dashboard',
        'items' => [
            ['label' => 'Beranda', 'icon' => 'house', 'href' => url('/admin/dashboard'), 'path' => '/admin/dashboard', 'prefix' => false],
        ],
    ],
    [
        'id' => 'menuData',
        'label' => 'Data (hanya baca)',
        'items' => [
            ['label' => 'Pengguna', 'icon' => 'users', 'href' => url('/admin/users'), 'path' => '/admin/users', 'prefix' => true],
            ['label' => 'Penanggulangan (Penerima)', 'icon' => 'recycle', 'href' => url('/admin/penerima'), 'path' => '/admin/penerima', 'prefix' => true],
            ['label' => 'Setoran Sampah', 'icon' => 'package-check', 'href' => url('/admin/deposits'), 'path' => '/admin/deposits', 'prefix' => true],
            ['label' => 'Penarikan Koin', 'icon' => 'wallet', 'href' => url('/admin/withdrawals'), 'path' => '/admin/withdrawals', 'prefix' => true],
        ],
    ],
    [
        'id' => 'menuLaporan',
        'label' => 'Laporan & Sistem',
        'items' => [
            ['label' => 'Analitik Lingkungan', 'icon' => 'chart-no-axes-combined', 'href' => url('/admin/analytics'), 'path' => '/admin/analytics', 'prefix' => true],
        ],
    ],
];

$simpleLinks = [];
if ($sidebarRole !== 'admin') {
    if ($sidebarRole === 'guru') {
        $simpleLinks[] = ['label' => 'Dashboard Guru', 'icon' => 'house', 'href' => url('/guru/dashboard'), 'path' => '/guru/dashboard', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Pengajuan Setoran', 'icon' => 'package-check', 'href' => url('/deposits'), 'path' => '/deposits', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Kuis Saya', 'icon' => 'clipboard-list', 'href' => url('/guru/quizzes'), 'path' => '/guru/quizzes', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Koin & Tarik Koin', 'icon' => 'wallet', 'href' => url('/waste-bank'), 'path' => '/waste-bank', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Setorin', 'icon' => 'recycle', 'href' => url('/receivers'), 'path' => '/receivers', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Gabung Kuis', 'icon' => 'clipboard-list', 'href' => url('/quiz/join'), 'path' => '/quiz/join', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Pratinjau Edukasi', 'icon' => 'book-open', 'href' => url('/materials'), 'path' => '/materials', 'prefix' => true];
    } elseif ($sidebarRole === 'penerima') {
        $simpleLinks[] = ['label' => 'Dashboard Penerima', 'icon' => 'house', 'href' => url('/penerima/dashboard'), 'path' => '/penerima/dashboard', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Setoran Masuk', 'icon' => 'package-check', 'href' => url('/penerima/deposits'), 'path' => '/penerima/deposits', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Kategori & Tarif Koin', 'icon' => 'file-spreadsheet', 'href' => url('/penerima/kategori'), 'path' => '/penerima/kategori', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Penarikan Koin', 'icon' => 'wallet', 'href' => url('/penerima/withdrawals'), 'path' => '/penerima/withdrawals', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Profil Penerima', 'icon' => 'user-round-cog', 'href' => url('/penerima/profil'), 'path' => '/penerima/profil', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Daftar Penerima', 'icon' => 'map-pin', 'href' => url('/receivers'), 'path' => '/receivers', 'prefix' => true];
    } else {
        $simpleLinks[] = ['label' => 'Dashboard', 'icon' => 'house', 'href' => url('/learner/dashboard'), 'path' => '/learner/dashboard', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Edukasi Lingkungan', 'icon' => 'book-open', 'href' => url('/materials'), 'path' => '/materials', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Gabung Kuis', 'icon' => 'clipboard-list', 'href' => url('/quiz/join'), 'path' => '/quiz/join', 'prefix' => false];
        $simpleLinks[] = ['label' => 'Progres Belajar', 'icon' => 'chart-no-axes-combined', 'href' => url('/progress'), 'path' => '/progress', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Setorin', 'icon' => 'recycle', 'href' => url('/receivers'), 'path' => '/receivers', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Pengajuan Setoran', 'icon' => 'package-check', 'href' => url('/deposits'), 'path' => '/deposits', 'prefix' => true];
        $simpleLinks[] = ['label' => 'Bank Sampah Digital', 'icon' => 'wallet', 'href' => url('/waste-bank'), 'path' => '/waste-bank', 'prefix' => false];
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
                                        <?= $lucide($item['icon']) ?>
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
                    <?= $lucide('book-open') ?>
                    <span>Pratinjau Edukasi</span>
                </a>
            </nav>
        <?php else: ?>
            <nav class="sidebar-nav" aria-label="Menu">
                <?php foreach ($simpleLinks as $link): ?>
                    <?php $active = $isActive($link['path'], $link['prefix']); ?>
                    <a class="sidebar-link<?= $active ? ' active' : '' ?>" href="<?= e($link['href']) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                        <?= $lucide($link['icon']) ?>
                        <span><?= e($link['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <div class="sidebar-divider" aria-hidden="true"></div>
        <?php $profileActive = $isActive('/profile', true); ?>
        <a class="sidebar-link<?= $profileActive ? ' active' : '' ?>" href="<?= e(url('/profile')) ?>"<?= $profileActive ? ' aria-current="page"' : '' ?>>
            <?= $lucide('user-round-cog') ?>
            <span>Profil &amp; Kata Sandi</span>
        </a>
    </div>
</aside>
