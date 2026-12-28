<?php
$pct = (float) ($summary['percentage'] ?? 0);
$r = 26;
$circ = 2 * M_PI * $r;
$offset = $circ * (1 - max(0, min(100, $pct)) / 100);
$avgScore = (float) ($quizSummary['avg_score'] ?? 0);
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Progres Pembelajaran</h1>
        <p class="text-secondary mb-0">Pantau materi yang telah selesai, riwayat kuis, dan perkembangan nilaimu.</p>
    </div>
    <a href="<?= e(url('/materials')) ?>" class="btn btn-success btn-sm align-self-start align-self-md-center">Lanjut Belajar</a>
</div>

<!-- Lumo inspired top KPI strip -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-ring-wrap">
                    <svg viewBox="0 0 68 68" width="68" height="68" role="img" aria-label="<?= e(number_format($pct, 0)) ?> persen selesai">
                        <circle cx="34" cy="34" r="<?= e($r) ?>" fill="none" stroke="#e2ece6" stroke-width="8"></circle>
                        <circle cx="34" cy="34" r="<?= e($r) ?>" fill="none" stroke="#198754" stroke-width="8"
                                stroke-linecap="round"
                                stroke-dasharray="<?= e(round($circ, 2)) ?>"
                                stroke-dashoffset="<?= e(round($offset, 2)) ?>"
                                transform="rotate(-90 34 34)"></circle>
                    </svg>
                    <div class="kpi-ring-text"><?= e(number_format($pct, 0)) ?>%</div>
                </div>
                <div>
                    <div class="small text-muted fw-semibold">Progres Materi</div>
                    <div class="fs-4 fw-bold text-success-emphasis"><?= e($summary['completed']) ?> / <?= e($summary['total_modules']) ?></div>
                    <div class="small text-muted">Materi selesai</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex flex-column justify-content-center">
                <div class="small text-muted fw-semibold">Percobaan Kuis</div>
                <div class="fs-3 fw-bold text-success-emphasis"><?= e($quizSummary['total_attempts']) ?></div>
                <div class="small text-muted"><?= e($quizSummary['passed_attempts']) ?> lulus • Nilai tertinggi: <?= e(number_format((float) $quizSummary['best_score'], 0)) ?>%</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex flex-column justify-content-center">
                <div class="small text-muted fw-semibold">Rata-rata Nilai Kuis</div>
                <div class="fs-3 fw-bold text-success-emphasis"><?= e(number_format($avgScore, 1)) ?>%</div>
                <div class="small text-muted">Dihitung dari seluruh kuis yang telah dikirim</div>
            </div>
        </div>
    </div>
</div>

<!-- Middle row: score progression SVG chart + category progress bars -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Perkembangan Nilai Kuis</h2>
            </div>
            <div class="card-body">
                <?php if ($scoreTrend === []): ?>
                    <div class="text-center text-muted py-5 small">
                        Belum ada data nilai kuis. Kerjakan kuis pertama untuk melihat grafik perkembanganmu!
                    </div>
                <?php else: ?>
                    <?php
                    $w = 560;
                    $h = 210;
                    $padL = 38;
                    $padR = 20;
                    $padT = 18;
                    $padB = 34;
                    $innerW = $w - $padL - $padR;
                    $innerH = $h - $padT - $padB;
                    $count = count($scoreTrend);
                    $points = [];
                    foreach ($scoreTrend as $idx => $row) {
                        $x = $count === 1 ? $padL + ($innerW / 2) : $padL + ($innerW * $idx / ($count - 1));
                        $val = max(0, min(100, (float) $row['score']));
                        $y = $padT + $innerH * (1 - $val / 100);
                        $points[] = ['x' => round($x, 1), 'y' => round($y, 1), 'val' => $val, 'label' => '#' . ($idx + 1), 'title' => (string) $row['quiz_title']];
                    }
                    $polyline = implode(' ', array_map(static fn (array $p): string => $p['x'] . ',' . $p['y'], $points));
                    ?>
                    <div class="table-responsive">
                        <svg viewBox="0 0 <?= e($w) ?> <?= e($h) ?>" width="100%" height="210" role="img" aria-label="Grafik perkembangan nilai kuis">
                            <?php foreach ([0, 25, 50, 75, 100] as $tick): ?>
                                <?php $ty = round($padT + $innerH * (1 - $tick / 100), 1); ?>
                                <line x1="<?= e($padL) ?>" y1="<?= e($ty) ?>" x2="<?= e($w - $padR) ?>" y2="<?= e($ty) ?>" stroke="#e5e7eb" stroke-width="1"></line>
                                <text x="<?= e($padL - 8) ?>" y="<?= e($ty + 4) ?>" text-anchor="end" font-size="11" fill="#6b7280"><?= e($tick) ?></text>
                            <?php endforeach; ?>
                            <?php if (count($points) >= 2): ?>
                                <polyline fill="none" stroke="#198754" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" points="<?= e($polyline) ?>"></polyline>
                            <?php endif; ?>
                            <?php foreach ($points as $p): ?>
                                <circle cx="<?= e($p['x']) ?>" cy="<?= e($p['y']) ?>" r="5" fill="#198754" stroke="#ffffff" stroke-width="2"></circle>
                                <text x="<?= e($p['x']) ?>" y="<?= e($h - 10) ?>" text-anchor="middle" font-size="11" fill="#6b7280"><?= e($p['label']) ?></text>
                            <?php endforeach; ?>
                        </svg>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Progres per Kategori</h2>
            </div>
            <div class="card-body d-flex flex-column gap-3">
                <?php if ($categories === []): ?>
                    <p class="small text-muted mb-0">Belum ada kategori materi terbit.</p>
                <?php else: ?>
                    <?php foreach ($categories as $cat): ?>
                        <div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold"><?= e($cat['category']) ?></span>
                                <span class="text-muted"><?= e($cat['completed']) ?>/<?= e($cat['total']) ?> (<?= e(number_format((float) $cat['percentage'], 0)) ?>%)</span>
                            </div>
                            <div class="progress" style="height: 0.65rem;">
                                <div class="progress-bar bg-success" style="width: <?= e($cat['percentage']) ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Bottom row: Quiz history & Module list -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Status Materi</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Materi</th>
                        <th scope="col">Kategori</th>
                        <th scope="col" class="text-end">Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($modules as $mod): ?>
                        <?php $st = (string) ($mod['status'] ?? ''); ?>
                        <tr>
                            <td><a href="<?= e(url('/materials/' . $mod['slug'])) ?>" class="fw-semibold text-decoration-none"><?= e($mod['title']) ?></a></td>
                            <td><span class="badge text-bg-light border"><?= e($mod['category']) ?></span></td>
                            <td class="text-end">
                                <?php if ($st === 'completed'): ?>
                                    <span class="badge text-bg-success">Selesai</span>
                                <?php elseif ($st === 'in_progress'): ?>
                                    <span class="badge text-bg-warning">Sedang dibaca</span>
                                <?php else: ?>
                                    <span class="badge text-bg-light text-muted">Belum mulai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Riwayat Kuis Terbaru</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Kuis</th>
                        <th scope="col" class="text-end">Nilai</th>
                        <th scope="col" class="text-end">Hasil</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($history === []): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">Belum ada riwayat kuis.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history as $item): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(url('/attempts/' . (int) $item['id'] . '/result')) ?>" class="fw-semibold text-decoration-none">
                                        <?= e($item['quiz_title']) ?>
                                    </a>
                                    <div class="text-muted"><?= e(format_datetime($item['submitted_at'] ?? null)) ?></div>
                                </td>
                                <td class="text-end fw-semibold"><?= e(number_format((float) $item['score'], 0)) ?>%</td>
                                <td class="text-end">
                                    <span class="badge <?= (int) $item['passed'] === 1 ? 'text-bg-success' : 'text-bg-danger' ?>">
                                        <?= (int) $item['passed'] === 1 ? 'Lulus' : 'Belum' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
