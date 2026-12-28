<?php
use App\Core\Session;

$flashSuccess = Session::getFlash('success');
$flashError = Session::getFlash('error');
$flashInfo = Session::getFlash('info');
$flashWrap = $flashWrap ?? true;
$messages = [
    'success' => is_string($flashSuccess) ? $flashSuccess : null,
    'danger' => is_string($flashError) ? $flashError : null,
    'info' => is_string($flashInfo) ? $flashInfo : null,
];
$hasMessage = $messages['success'] !== null || $messages['danger'] !== null || $messages['info'] !== null;
?>
<?php if ($hasMessage): ?>
    <?php if ($flashWrap): ?><div class="container mt-3"><?php else: ?><div class="mb-3"><?php endif; ?>
        <?php foreach ($messages as $type => $text): ?>
            <?php if ($text !== null && $text !== ''): ?>
                <div class="alert alert-<?= e($type) ?> alert-dismissible fade show shadow-sm mb-2" role="alert">
                    <?= e($text) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
