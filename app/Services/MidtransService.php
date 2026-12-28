<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Klien payout Midtrans Iris (pengiriman uang ke rekening/e-wallet).
 * Semua kunci diambil dari .env; bila API key kosong, layanan dianggap belum dikonfigurasi.
 */
final class MidtransService
{
    /** @var array<string, mixed> */
    private array $config;

    /**
     * @param array<string, mixed>|null $config
     */
    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (array) config('midtrans', []);
    }

    public function isConfigured(): bool
    {
        return $this->creatorKey() !== '';
    }

    private function creatorKey(): string
    {
        $creator = trim((string) ($this->config['creator_key'] ?? ''));
        return $creator !== '' ? $creator : trim((string) ($this->config['api_key'] ?? ''));
    }

    private function approverKey(): string
    {
        $approver = trim((string) ($this->config['approver_key'] ?? ''));
        return $approver !== '' ? $approver : trim((string) ($this->config['api_key'] ?? ''));
    }

    /**
     * Kirim payout ke rekening/e-wallet tujuan.
     *
     * @param array<string, mixed> $withdrawal baris withdrawals
     * @return array{ok: true, reference_id: string}|array{ok: false, error: string}
     */
    public function payout(array $withdrawal): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Midtrans Iris belum dikonfigurasi.'];
        }

        $id = (int) ($withdrawal['id'] ?? 0);
        $payload = [
            'payouts' => [[
                'merchant_ref_id' => 'WD-' . $id,
                'beneficiary_name' => (string) $withdrawal['account_name'],
                'beneficiary_account' => (string) $withdrawal['account_number'],
                'beneficiary_bank' => strtolower((string) $withdrawal['bank_code']),
                'amount' => number_format((float) $withdrawal['amount_rupiah'], 0, '', ''),
                'notes' => 'Penukaran koin ECOCYCLE #' . $id,
            ]],
        ];

        $response = $this->post($this->path('payout_path', '/v2/payouts'), $payload, $this->creatorKey(), 'WD-' . $id);
        if (!$response['ok']) {
            return ['ok' => false, 'error' => $response['error']];
        }

        $body = $response['body'];
        $referenceId = '';
        if (isset($body['payouts'][0]['reference_no'])) {
            $referenceId = (string) $body['payouts'][0]['reference_no'];
        } elseif (isset($body['reference_no'])) {
            $referenceId = (string) $body['reference_no'];
        }
        if ($referenceId === '') {
            return ['ok' => false, 'error' => 'Midtrans tidak mengembalikan nomor referensi payout.'];
        }

        // Bila kunci approver tersedia, setujui payout yang baru dibuat.
        if ($this->approverKey() !== '' && $this->approverKey() !== $this->creatorKey()) {
            $approve = $this->post(
                $this->path('approve_path', '/v2/payouts/approve'),
                ['reference_no' => [$referenceId]],
                $this->approverKey(),
                'WD-' . $id . '-approve'
            );
            if (!$approve['ok']) {
                return ['ok' => false, 'error' => 'Payout dibuat (' . $referenceId . ') tetapi gagal disetujui: ' . $approve['error']];
            }
        }

        return ['ok' => true, 'reference_id' => $referenceId];
    }

    private function path(string $key, string $default): string
    {
        $path = trim((string) ($this->config[$key] ?? $default));
        return $path === '' ? $default : $path;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{ok: true, body: array<string, mixed>}|array{ok: false, error: string}
     */
    private function post(string $path, array $payload, string $apiKey, string $idempotencyKey): array
    {
        $baseUrl = rtrim(trim((string) ($this->config['base_url'] ?? 'https://api.midtrans.com')), '/');
        $url = $baseUrl . '/' . ltrim($path, '/');
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'error' => 'Tidak dapat memulai permintaan Midtrans.'];
        }
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json === false ? '{}' : $json,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Basic ' . base64_encode($apiKey . ':'),
                'X-IDEMPOTENCY-KEY: ' . $idempotencyKey,
            ],
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'error' => 'Gagal menghubungi Midtrans: ' . ($curlError !== '' ? $curlError : 'kesalahan jaringan')];
        }

        $body = json_decode((string) $raw, true);
        $body = is_array($body) ? $body : [];
        if ($httpCode < 200 || $httpCode >= 300) {
            $message = (string) ($body['error_message'] ?? $body['message'] ?? ('HTTP ' . $httpCode));
            return ['ok' => false, 'error' => $message];
        }

        // Respons payout membuat array payouts; periksa status per item.
        if (isset($body['payouts'][0]['status']) && in_array((string) $body['payouts'][0]['status'], ['failed', 'rejected'], true)) {
            $reason = (string) ($body['payouts'][0]['error_message'] ?? 'ditolak bank tujuan');
            return ['ok' => false, 'error' => $reason];
        }
        if (isset($body['status_code']) && (string) $body['status_code'] !== '' && !isset($body['payouts']) && !isset($body['reference_no'])) {
            // Misalnya 200 dengan status_code "201" untuk approve.
            return ['ok' => true, 'body' => $body];
        }

        return ['ok' => true, 'body' => $body];
    }
}
