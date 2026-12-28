<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Database;
use InvalidArgumentException;

/**
 * Validator input sisi server.
 *
 * Aturan yang didukung:
 *   required, email, min:n, max:n, confirmed, password_strength, phone,
 *   in:a,b,c, numeric, integer, min_value:n, max_value:n,
 *   unique:tabel,kolom[,id_diabaikan]
 *
 * Setiap field menyimpan pesan error pertama.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /** @var array<string, mixed> */
    private array $data = [];

    /** @var array<string, string> */
    private array $labels = [];

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $rules
     * @param array<string, string> $labels
     */
    public static function make(array $data, array $rules, array $labels = []): self
    {
        $validator = new self();
        $validator->data = $data;
        $validator->labels = $labels;

        foreach ($rules as $field => $ruleString) {
            $validator->check($field, $ruleString);
        }

        return $validator;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function first(?string $field = null): ?string
    {
        if ($field !== null) {
            return $this->errors[$field] ?? null;
        }
        $first = reset($this->errors);
        return $first === false ? null : $first;
    }

    private function check(string $field, string $rules): void
    {
        $label = $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
        $value = $this->data[$field] ?? null;
        $keepRaw = in_array($field, [
            'password',
            'password_confirmation',
            'current_password',
            'new_password',
            'new_password_confirmation',
        ], true);
        if (is_string($value) && !$keepRaw) {
            $value = trim($value);
        }

        $ruleList = explode('|', $rules);
        $required = in_array('required', $ruleList, true);
        $isEmpty = $value === null || (is_string($value) && trim($value) === '');

        if ($isEmpty) {
            if ($required) {
                $this->errors[$field] = $label . ' wajib diisi.';
            }
            return;
        }

        foreach ($ruleList as $rule) {
            if ($rule === 'required') {
                continue;
            }

            [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
            $stringValue = (string) $value;

            $error = match ($name) {
                'email' => filter_var($value, FILTER_VALIDATE_EMAIL) === false
                    ? $label . ' harus berupa alamat email yang valid.'
                    : null,
                'min' => mb_strlen($stringValue) < (int) $param
                    ? $label . ' minimal ' . (int) $param . ' karakter.'
                    : null,
                'max' => mb_strlen($stringValue) > (int) $param
                    ? $label . ' maksimal ' . (int) $param . ' karakter.'
                    : null,
                'confirmed' => !hash_equals((string) ($this->data[$field . '_confirmation'] ?? ''), $stringValue)
                    ? 'Konfirmasi ' . mb_strtolower($label) . ' tidak cocok.'
                    : null,
                'password_strength' => preg_match('/[A-Za-z]/', $stringValue) !== 1 || preg_match('/[0-9]/', $stringValue) !== 1
                    ? $label . ' harus berisi huruf dan angka.'
                    : null,
                'phone' => preg_match('/^[0-9+\-\s]{8,20}$/', $stringValue) !== 1
                    ? $label . ' hanya boleh berisi angka, spasi, +, atau - (8-20 karakter).'
                    : null,
                'in' => !in_array($stringValue, array_map('trim', explode(',', (string) $param)), true)
                    ? $label . ' tidak valid.'
                    : null,
                'numeric' => !is_numeric($stringValue)
                    ? $label . ' harus berupa angka.'
                    : null,
                'integer' => filter_var($stringValue, FILTER_VALIDATE_INT) === false
                    ? $label . ' harus berupa bilangan bulat.'
                    : null,
                'min_value' => !is_numeric($stringValue) || (float) $stringValue < (float) $param
                    ? $label . ' minimal ' . $param . '.'
                    : null,
                'max_value' => !is_numeric($stringValue) || (float) $stringValue > (float) $param
                    ? $label . ' maksimal ' . $param . '.'
                    : null,
                'unique' => $this->isUnique($field, (string) $param)
                    ? null
                    : $label . ' sudah terdaftar.',
                default => null,
            };

            if ($error !== null) {
                $this->errors[$field] = $error;
                return;
            }
        }
    }

    private function isUnique(string $field, string $param): bool
    {
        $parts = explode(',', $param);
        $table = trim($parts[0] ?? '');
        $column = trim($parts[1] ?? '');
        $ignoreId = isset($parts[2]) && $parts[2] !== '' ? (int) $parts[2] : null;

        $identifier = '/^[A-Za-z_][A-Za-z0-9_]*$/';
        if (preg_match($identifier, $table) !== 1 || preg_match($identifier, $column) !== 1) {
            throw new InvalidArgumentException('Aturan unique tidak valid: ' . $param);
        }

        $value = $this->data[$field] ?? '';
        $value = is_string($value) ? trim($value) : $value;

        $quote = Database::isPostgres() ? '"' : '`';
        $sql = sprintf('SELECT COUNT(*) FROM %s%s%s WHERE %s%s%s = ?', $quote, $table, $quote, $quote, $column, $quote);
        $params = [$value];

        if ($ignoreId !== null) {
            $sql .= sprintf(' AND %sid%s <> ?', $quote, $quote);
            $params[] = $ignoreId;
        }

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() === 0;
    }
}
