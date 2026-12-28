<?php

declare(strict_types=1);

namespace App\Helpers;

use finfo;
use RuntimeException;

/**
 * Helper unggahan gambar aman (cover materi, bukti setoran).
 * Validasi ukuran, ekstensi, dan MIME nyata menggunakan finfo.
 */
final class Upload
{
    public const MAX_BYTES = 2 * 1024 * 1024; // 2 MB

    /** @var array<string, string> */
    private const MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Unggah gambar ke subfolder public/uploads/<subdir>/.
     * Mengembalikan ['ok' => true, 'path' => '/uploads/<subdir>/<acak>.ext'] atau ['ok' => false, 'error' => '...'].
     *
     * @param array<string, mixed> $file
     * @return array{ok: true, path: string}|array{ok: false, error: string}
     */
    public static function storeImage(array $file, string $subdir, int $maxBytes = self::MAX_BYTES): array
    {
        if (preg_match('/^[a-z0-9_-]+$/', $subdir) !== 1) {
            throw new RuntimeException('Subdirektori unggahan tidak valid.');
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => self::uploadErrorMessage($error)];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);

        if ($tmpName === '' || !is_file($tmpName)) {
            return ['ok' => false, 'error' => 'File unggahan tidak ditemukan.'];
        }
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => 'Ukuran gambar maksimal ' . (int) ceil($maxBytes / 1024 / 1024) . ' MB.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) ($finfo->file($tmpName) ?: '');
        $ext = self::MIME_TO_EXT[$mime] ?? null;
        if ($ext === null) {
            return ['ok' => false, 'error' => 'Format gambar harus JPG, PNG, atau WEBP.'];
        }

        $targetDir = BASE_PATH . '/public/uploads/' . $subdir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'error' => 'Folder unggahan tidak dapat dibuat.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = $targetDir . '/' . $filename;

        if (!is_uploaded_file($tmpName) || !move_uploaded_file($tmpName, $destination)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan file gambar yang diunggah.'];
        }

        return ['ok' => true, 'path' => '/uploads/' . $subdir . '/' . $filename];
    }

    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran gambar melebihi batas maksimal server.',
            UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Silakan coba lagi.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file gambar yang dipilih.',
            default => 'Terjadi kesalahan saat mengunggah gambar.',
        };
    }
}
