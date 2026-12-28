<?php

declare(strict_types=1);

/**
 * Helper uji sederhana tanpa dependensi.
 */
final class TestCase
{
    public static int $passed = 0;
    public static int $failed = 0;

    /** @var array<int, string> */
    public static array $failures = [];

    /** @var array<int, string> */
    public static array $skipped = [];

    public static function run(string $group, callable $test): void
    {
        fwrite(STDOUT, '== ' . $group . ' ==' . PHP_EOL);
        try {
            $test();
        } catch (Throwable $e) {
            self::$failed++;
            self::$failures[] = $group . ': exception ' . $e->getMessage();
            fwrite(STDOUT, '  ERROR exception: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')' . PHP_EOL);
        }
    }

    public static function assertTrue(bool $condition, string $label): void
    {
        if ($condition) {
            self::$passed++;
            fwrite(STDOUT, '  OK    ' . $label . PHP_EOL);
            return;
        }
        self::$failed++;
        self::$failures[] = $label;
        fwrite(STDOUT, '  FAIL  ' . $label . PHP_EOL);
    }

    public static function assertSame(mixed $expected, mixed $actual, string $label): void
    {
        $ok = $expected === $actual;
        self::assertTrue(
            $ok,
            $ok ? $label : $label . ' (diharapkan ' . var_export($expected, true) . ', didapat ' . var_export($actual, true) . ')'
        );
    }

    public static function assertContains(string $needle, string $haystack, string $label): void
    {
        self::assertTrue(str_contains($haystack, $needle), $label . ' (mengandung "' . $needle . '")');
    }

    public static function assertNotContains(string $needle, string $haystack, string $label): void
    {
        self::assertTrue(!str_contains($haystack, $needle), $label . ' (tidak mengandung "' . $needle . '")');
    }

    public static function skip(string $message): void
    {
        self::$skipped[] = $message;
        fwrite(STDOUT, '  SKIP  ' . $message . PHP_EOL);
    }

    public static function summary(): int
    {
        fwrite(STDOUT, PHP_EOL . 'Ringkasan: ' . self::$passed . ' lulus, ' . self::$failed . ' gagal, ' . count(self::$skipped) . ' dilewati.' . PHP_EOL);
        if (self::$failures !== []) {
            fwrite(STDOUT, 'Daftar gagal:' . PHP_EOL);
            foreach (self::$failures as $failure) {
                fwrite(STDOUT, ' - ' . $failure . PHP_EOL);
            }
        }
        return self::$failed === 0 ? 0 : 1;
    }
}
