<?php

declare(strict_types=1);

use App\Helpers\Validator;

TestCase::run('Unit: Validator', static function (): void {
    $labels = [
        'name' => 'Nama lengkap',
        'email' => 'Email',
        'phone' => 'Nomor telepon',
        'password' => 'Kata sandi',
    ];

    $empty = Validator::make([], [
        'name' => 'required',
        'email' => 'required|email',
        'password' => 'required|min:8|password_strength|confirmed',
    ], $labels);
    TestCase::assertTrue($empty->fails(), 'Data kosong ditolak');
    TestCase::assertSame('Nama lengkap wajib diisi.', $empty->first('name'), 'Pesan required nama');
    TestCase::assertSame('Email wajib diisi.', $empty->first('email'), 'Pesan required email');
    TestCase::assertSame('Kata sandi wajib diisi.', $empty->first('password'), 'Pesan required kata sandi');

    $badEmail = Validator::make(['email' => 'bukan-email'], ['email' => 'required|email'], $labels);
    TestCase::assertTrue($badEmail->fails(), 'Email tidak valid ditolak');
    TestCase::assertSame('Email harus berupa alamat email yang valid.', $badEmail->first('email'), 'Pesan email tidak valid');

    $shortName = Validator::make(['name' => 'Al'], ['name' => 'required|min:3'], $labels);
    TestCase::assertTrue($shortName->fails(), 'Nama terlalu pendek ditolak');

    $longName = Validator::make(['name' => str_repeat('a', 101)], ['name' => 'required|max:100'], $labels);
    TestCase::assertTrue($longName->fails(), 'Nama terlalu panjang ditolak');

    $weak = Validator::make(['password' => 'abcdefgh'], ['password' => 'required|min:8|password_strength'], $labels);
    TestCase::assertTrue($weak->fails(), 'Kata sandi tanpa angka ditolak');
    TestCase::assertSame('Kata sandi harus berisi huruf dan angka.', $weak->first('password'), 'Pesan kekuatan kata sandi');

    $noLetter = Validator::make(['password' => '12345678'], ['password' => 'required|min:8|password_strength'], $labels);
    TestCase::assertTrue($noLetter->fails(), 'Kata sandi tanpa huruf ditolak');

    $shortPass = Validator::make(['password' => 'Ab1'], ['password' => 'required|min:8|password_strength'], $labels);
    TestCase::assertTrue($shortPass->fails(), 'Kata sandi kurang dari 8 karakter ditolak');

    $mismatch = Validator::make(
        ['password' => 'Rahasia123', 'password_confirmation' => 'Rahasia124'],
        ['password' => 'required|min:8|password_strength|confirmed'],
        $labels
    );
    TestCase::assertTrue($mismatch->fails(), 'Konfirmasi kata sandi tidak cocok ditolak');
    TestCase::assertSame('Konfirmasi kata sandi tidak cocok.', $mismatch->first('password'), 'Pesan konfirmasi kata sandi');

    $badPhone = Validator::make(['phone' => 'abc12345'], ['phone' => 'phone'], $labels);
    TestCase::assertTrue($badPhone->fails(), 'Nomor telepon berisi huruf ditolak');

    $optionalEmpty = Validator::make(['name' => 'Budi Santoso', 'phone' => ''], [
        'name' => 'required|min:3|max:100',
        'phone' => 'phone',
    ], $labels);
    TestCase::assertTrue(!$optionalEmpty->fails(), 'Nomor telepon opsional boleh kosong');

    $valid = Validator::make([
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'phone' => '0812-3456-7890',
        'password' => 'Rahasia123',
        'password_confirmation' => 'Rahasia123',
    ], [
        'name' => 'required|min:3|max:100',
        'email' => 'required|email|max:150',
        'phone' => 'phone',
        'password' => 'required|min:8|max:72|password_strength|confirmed',
    ], $labels);
    TestCase::assertTrue(!$valid->fails(), 'Data pendaftaran valid diterima');
    TestCase::assertSame(null, $valid->first(), 'Tidak ada error untuk data valid');

    // Aturan tambahan Tahap 2
    $badUnit = Validator::make(['unit' => 'ton'], ['unit' => 'required|in:kg,item,liter'], ['unit' => 'Satuan']);
    TestCase::assertTrue($badUnit->fails(), 'Satuan di luar daftar ditolak aturan in');

    $okUnit = Validator::make(['unit' => 'kg'], ['unit' => 'required|in:kg,item,liter'], ['unit' => 'Satuan']);
    TestCase::assertTrue(!$okUnit->fails(), 'Satuan valid diterima aturan in');

    $negPoints = Validator::make(['points' => '-1'], ['points' => 'required|numeric|min_value:0'], ['points' => 'Poin']);
    TestCase::assertTrue($negPoints->fails(), 'Poin negatif ditolak aturan min_value');

    $zeroPoints = Validator::make(['points' => '0'], ['points' => 'required|numeric|min_value:0|max_value:100'], ['points' => 'Poin']);
    TestCase::assertTrue(!$zeroPoints->fails(), 'Poin nol diterima aturan numeric + min_value:0');

    $badInt = Validator::make(['role_id' => 'abc'], ['role_id' => 'required|integer'], ['role_id' => 'Role']);
    TestCase::assertTrue($badInt->fails(), 'Nilai non-integer ditolak aturan integer');

    $overMax = Validator::make(['points' => '101'], ['points' => 'required|numeric|max_value:100'], ['points' => 'Poin']);
    TestCase::assertTrue($overMax->fails(), 'Poin melebihi batas ditolak aturan max_value');
});
