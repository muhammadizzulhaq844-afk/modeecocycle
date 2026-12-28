<?php

declare(strict_types=1);

/**
 * Runner pengujian ECOCYCLE.
 * Jalankan: php tests/run.php
 *
 * Uji unit selalu dijalankan.
 * Uji integrasi dijalankan jika database dapat dihubungi; jika tidak, dilewati.
 */

require dirname(__DIR__) . '/bootstrap.php';
require __DIR__ . '/TestCase.php';

foreach (glob(__DIR__ . '/Unit/*.php') ?: [] as $file) {
    require $file;
}

$dbAvailable = false;
try {
    \App\Core\Database::connection()->query('SELECT 1');
    $dbAvailable = true;
} catch (Throwable $e) {
    TestCase::$skipped[] = 'Uji integrasi dilewati: database tidak dapat dihubungi (' . $e->getMessage() . ')';
    fwrite(STDOUT, '== Integrasi ==' . PHP_EOL);
    fwrite(STDOUT, '  SKIP  Database tidak dapat dihubungi. Jalankan scripts/install.php dan cek .env.' . PHP_EOL);
}

if ($dbAvailable) {
    foreach (glob(__DIR__ . '/Integration/*.php') ?: [] as $file) {
        require $file;
    }
}

exit(TestCase::summary());
