<?php

declare(strict_types=1);

use App\Core\Env;

/**
 * Konfigurasi payout Midtrans Iris untuk penukaran koin menjadi uang.
 * Kosongkan MIDTRANS_IRIS_API_KEY bila belum punya akun: penerima dapat menandai transfer manual.
 */
return [
    'api_key' => trim((string) Env::get('MIDTRANS_IRIS_API_KEY', '')),
    'creator_key' => trim((string) Env::get('MIDTRANS_IRIS_CREATOR_KEY', '')),
    'approver_key' => trim((string) Env::get('MIDTRANS_IRIS_APPROVER_KEY', '')),
    'base_url' => trim((string) Env::get('MIDTRANS_IRIS_BASE_URL', 'https://api.midtrans.com')),
    'payout_path' => trim((string) Env::get('MIDTRANS_IRIS_PAYOUT_PATH', '/v2/payouts')),
    'approve_path' => trim((string) Env::get('MIDTRANS_IRIS_APPROVE_PATH', '/v2/payouts/approve')),
];
