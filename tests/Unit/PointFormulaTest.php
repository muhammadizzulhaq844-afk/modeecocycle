<?php

declare(strict_types=1);

use App\Services\PointService;

TestCase::run('Unit: formula poin setoran', static function (): void {
    TestCase::assertSame(20, PointService::calculatePoints('2', '10.00'), 'Contoh spesifikasi: 2 kg plastik x 10 poin/kg = 20 poin');
    TestCase::assertSame(10, PointService::calculatePoints('2', '5.00'), '2 kg x 5 poin = 10 poin');
    TestCase::assertSame(15, PointService::calculatePoints('3.00', '5.00'), '3 kg x 5 poin = 15 poin');
    TestCase::assertSame(3, PointService::calculatePoints('0.5', '5.00'), '0,5 kg x 5 poin = 2,5 dibulatkan ke atas menjadi 3');
    TestCase::assertSame(1, PointService::calculatePoints('0.1', '5.00'), '0,1 kg x 5 poin = 0,5 dibulatkan ke atas menjadi 1');
    TestCase::assertSame(1700, PointService::calculatePoints('1000', '1.70'), 'Batas 1000 x 1,70 = 1700 poin');
    TestCase::assertSame(25, PointService::calculatePoints('1', '25.00'), 'Kategori item 1 x 25 poin = 25 poin');
    TestCase::assertSame(0, PointService::calculatePoints('2', '0.00'), 'Tarif 0 poin = 0 poin');
    TestCase::assertSame(0, PointService::calculatePoints('0', '5.00'), 'Jumlah 0 = 0 poin');
    TestCase::assertSame(0, PointService::calculatePoints('-3', '5.00'), 'Jumlah negatif = 0 poin');
    TestCase::assertSame(0, PointService::calculatePoints('2', '-5.00'), 'Tarif negatif = 0 poin');
    TestCase::assertSame(0, PointService::calculatePoints('bukan-angka', '5.00'), 'Jumlah bukan angka = 0 poin');

    TestCase::assertTrue(PointService::isEligibleRole('siswa'), 'Role siswa berhak menerima poin');
    TestCase::assertTrue(PointService::isEligibleRole('masyarakat'), 'Role masyarakat berhak menerima poin');
    TestCase::assertTrue(!PointService::isEligibleRole('admin'), 'Role admin tidak berhak menerima poin');
    TestCase::assertTrue(PointService::isEligibleRole('guru'), 'Role guru berhak menerima koin');
    TestCase::assertTrue(!PointService::isEligibleRole('admin') && !PointService::isEligibleRole('penerima'), 'Role admin dan penerima tidak berhak menerima koin');
});
