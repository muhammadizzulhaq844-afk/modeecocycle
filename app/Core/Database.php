<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use Throwable;

/**
 * Koneksi PDO tunggal (lazy) untuk seluruh aplikasi.
 * Mendukung PostgreSQL (Supabase) sebagai driver utama dan MySQL/MariaDB (driver lama).
 * Semua query aplikasi wajib memakai prepared statement.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function driver(): string
    {
        $driver = strtolower(trim((string) config('database.driver', 'pgsql')));
        return $driver === 'mysql' ? 'mysql' : 'pgsql';
    }

    public static function isPostgres(): bool
    {
        return self::driver() === 'pgsql';
    }

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $config = config('database');
            $isPostgres = self::isPostgres();

            if ($isPostgres) {
                $dsn = sprintf(
                    'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
                    (string) $config['host'],
                    (int) $config['port'],
                    (string) $config['name'],
                    (string) ($config['sslmode'] ?? 'require')
                );
            } else {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    (string) $config['host'],
                    (int) $config['port'],
                    (string) $config['name'],
                    (string) $config['charset']
                );
            }

            try {
                self::$pdo = new PDO($dsn, (string) $config['user'], (string) $config['pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_STRINGIFY_FETCHES => false,
                ]);

                if ($isPostgres) {
                    // Jam aplikasi memakai zona waktu yang sama dengan PHP agar NOW() konsisten.
                    $timezone = (string) config('app.timezone', 'Asia/Jakarta');
                    self::$pdo->exec("SET TIME ZONE '" . str_replace("'", "''", $timezone) . "'");
                }
            } catch (PDOException $e) {
                throw new PDOException('Koneksi database gagal: ' . $e->getMessage(), (int) $e->getCode(), $e);
            }
        }

        return self::$pdo;
    }

    /**
     * Jalankan beberapa query dalam satu transaksi.
     * Rollback otomatis jika terjadi exception.
     *
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();

        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
