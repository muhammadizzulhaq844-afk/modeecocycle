<?php
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Hasil Kuis: <?= e($quiz['title']) ?></h1>
        <p class="text-secondary mb-0">Kode kuis: <span class="font-monospace fw-semibold"><?= e($quiz['access_code'] ?? '-') ?></span> &bull; <?= e(count($attempts)) ?> percobaan selesai</p>
    </div>
    <a href="<?= e(url('/guru/quizzes/' . (int) $quiz['id'] . '/edit')) ?>" class="btn btn-outline-secondary btn-sm align-self-start align-self-md-center">Kembali</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
            <tr>
                <th scope="col">Nama</th>
                <th scope="col">Email</th>
                <th scope="col" class="text-end">Nilai</th>
                <th scope="col" class="text-center">Benar</th>
                <th scope="col">Status</th>
                <th scope="col">Dikirim</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($attempts === []): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengguna yang menyelesaikan kuis ini.</td></tr>
            <?php else: ?>
                <?php foreach ($attempts as $row): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($row['user_name']) ?></td>
                        <td class="text-muted"><?= e($row['user_email']) ?></td>
                        <td class="text-end fw-semibold"><?= e(number_format((float) $row['score'], 0)) ?>%</td>
                        <td class="text-center"><?= e($row['correct_count']) ?>/<?= e($row['total_questions']) ?></td>
                        <td><span class="badge <?= (int) $row['passed'] === 1 ? 'text-bg-success' : 'text-bg-danger' ?>"><?= (int) $row['passed'] === 1 ? 'Lulus' : 'Belum lulus' ?></span></td>
                        <td class="text-muted text-nowrap"><?= e(format_datetime($row['submitted_at'] ?? null)) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
