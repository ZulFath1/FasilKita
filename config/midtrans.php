<?php

$production = (bool) env('MIDTRANS_IS_PRODUCTION', false);

return [
    'server_key' => env('MIDTRANS_SERVER_KEY', ''),
    'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
    // Signature Secret Key untuk verifikasi notifikasi. Akun lama: boleh kosong (sama dengan server key).
    'signature_key' => env('MIDTRANS_SIGNATURE_KEY', ''),
    'is_production' => $production,

    'snap_url' => $production
        ? 'https://app.midtrans.com/snap/v1/transactions'
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions',

    'snap_js_url' => $production
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',

    'api_url' => $production
        ? 'https://api.midtrans.com/v2'
        : 'https://api.sandbox.midtrans.com/v2',
];
