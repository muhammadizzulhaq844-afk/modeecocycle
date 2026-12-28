<?php

declare(strict_types=1);

use App\Services\ProgressService;
use App\Services\QuizService;

TestCase::run('Unit: QuizScoring', static function (): void {
    // 100% lulus
    $allRight = QuizService::calculateScore(3, 3, 70);
    TestCase::assertSame(100.0, $allRight['score'], '3/3 menghasilkan nilai 100');
    TestCase::assertSame(3, $allRight['correct'], '3 benar');
    TestCase::assertSame(0, $allRight['wrong'], '0 salah');
    TestCase::assertTrue($allRight['passed'], '100 >= 70 lulus');

    // 2/3 = 66.67 belum lulus untuk target 70
    $twoThirds = QuizService::calculateScore(2, 3, 70);
    TestCase::assertSame(66.67, $twoThirds['score'], '2/3 menghasilkan 66.67');
    TestCase::assertSame(1, $twoThirds['wrong'], '1 salah');
    TestCase::assertTrue(!$twoThirds['passed'], '66.67 < 70 belum lulus');

    // Tepat di batas lulus
    $boundary = QuizService::calculateScore(7, 10, 70);
    TestCase::assertSame(70.0, $boundary['score'], '7/10 menghasilkan 70');
    TestCase::assertTrue($boundary['passed'], '70 >= 70 lulus');

    // 0/3 gagal
    $zero = QuizService::calculateScore(0, 3, 70);
    TestCase::assertSame(0.0, $zero['score'], '0/3 menghasilkan 0');
    TestCase::assertTrue(!$zero['passed'], '0/3 tidak lulus');

    // 0 soal tidak memicu division by zero
    $empty = QuizService::calculateScore(0, 0, 70);
    TestCase::assertSame(0.0, $empty['score'], '0 soal menghasilkan nilai 0 aman');
    TestCase::assertTrue(!$empty['passed'], '0 soal tidak lulus');

    // Role pembelajar vs pratinjau
    TestCase::assertTrue(ProgressService::isLearner('siswa'), 'Role siswa adalah pembelajar');
    TestCase::assertTrue(ProgressService::isLearner('masyarakat'), 'Role masyarakat adalah pembelajar');
    TestCase::assertTrue(!ProgressService::isLearner('admin'), 'Role admin bukan pembelajar');
    TestCase::assertTrue(!ProgressService::isLearner('guru'), 'Role guru bukan pembelajar');
});
