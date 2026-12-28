<?php

declare(strict_types=1);

use App\Helpers\Csrf;

TestCase::run('Unit: CSRF', static function (): void {
    $_SESSION = [];

    $token = Csrf::token();
    TestCase::assertSame(64, strlen($token), 'Token CSRF 64 karakter hex (32 byte)');
    TestCase::assertSame($token, Csrf::token(), 'Token sama dalam satu sesi');

    TestCase::assertTrue(Csrf::verify($token), 'Token benar diterima');
    TestCase::assertTrue(!Csrf::verify($token . 'x'), 'Token salah ditolak');
    TestCase::assertTrue(!Csrf::verify(''), 'Token kosong ditolak');
    TestCase::assertTrue(!Csrf::verify(null), 'Token null ditolak');

    $field = Csrf::field();
    TestCase::assertContains('name="_token"', $field, 'csrf_field menghasilkan input hidden _token');
    TestCase::assertContains($token, $field, 'csrf_field berisi token aktif');

    Csrf::rotate();
    TestCase::assertTrue(!Csrf::verify($token), 'Token lama tidak berlaku setelah rotate');
    TestCase::assertTrue(Csrf::verify(Csrf::token()), 'Token baru berlaku setelah rotate');
});
