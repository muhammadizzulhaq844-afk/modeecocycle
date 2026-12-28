<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Role
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT id, name, label FROM roles WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByName(string $name): ?array
    {
        $stmt = Database::connection()->prepare('SELECT id, name, label FROM roles WHERE name = ? LIMIT 1');
        $stmt->execute([$name]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return Database::connection()->query('SELECT id, name, label FROM roles ORDER BY id')->fetchAll();
    }
}
