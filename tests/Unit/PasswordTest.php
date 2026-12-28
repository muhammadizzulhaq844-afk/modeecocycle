<?php

declare(strict_types=1);

TestCase::run('Unit: Password hashing', static function (): void {
    $plain = 'Rahasia123!';
    $hash = password_hash($plain, PASSWORD_DEFAULT);

    TestCase::assertTrue($hash !== $plain, 'Hash berbeda dari teks asli');
    TestCase::assertTrue(password_verify($plain, $hash), 'password_verify menerima kata sandi benar');
    TestCase::assertTrue(!password_verify('SalahSekali1', $hash), 'password_verify menolak kata sandi salah');

    $second = password_hash($plain, PASSWORD_DEFAULT);
    TestCase::assertTrue($second !== $hash, 'Dua hash untuk kata sandi sama berbeda (salt acak)');
    TestCase::assertTrue(password_verify($plain, $second), 'Hash kedua tetap dapat diverifikasi');

    TestCase::assertTrue(!password_needs_rehash($hash, PASSWORD_DEFAULT), 'Hash baru tidak perlu rehash');
});
