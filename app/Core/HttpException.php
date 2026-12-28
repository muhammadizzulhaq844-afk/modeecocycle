<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Exception dengan kode status HTTP (403, 404, 405, ...).
 */
final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message);
    }
}
