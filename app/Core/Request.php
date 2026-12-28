<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Representasi request HTTP.
 */
final class Request
{
    public string $method = 'GET';
    public string $path = '/';

    /** @var array<string, mixed> */
    public array $query = [];

    /** @var array<string, mixed> */
    public array $post = [];

    /** @var array<string, mixed> */
    public array $files = [];

    /** @var array<string, string> Parameter route, mis. ['id' => '5'] */
    public array $params = [];

    /** @var array<string, mixed> */
    public array $server = [];

    public static function capture(): self
    {
        $request = new self();
        $request->server = $_SERVER;
        $request->method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $request->query = $_GET;
        $request->post = $_POST;
        $request->files = $_FILES;

        $uriPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $base = rtrim(dirname($scriptName), '/');
        if ($base === '.' || $base === '\\') {
            $base = '';
        }

        $path = $uriPath;
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }

        // Fallback untuk server tanpa mod_rewrite: public/index.php?r=/login
        if (isset($_GET['r']) && is_string($_GET['r']) && $_GET['r'] !== '') {
            $path = $_GET['r'];
        }

        $trimmed = trim(rawurldecode($path), '/');
        $request->path = $trimmed === '' ? '/' : '/' . $trimmed;

        return $request;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
