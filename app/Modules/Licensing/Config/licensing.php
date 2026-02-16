<?php

return [

    'enabled' => true,

    'api_key' => 'Vv7RmOx9jvZocXZzlcB35n4dwQIyOobu',

    'developer_license_key' => env('DEVELOPER_LICENSE_KEY'),

    'license_key' => env('LICENSE_KEY'),

    'purchase_code' => env('PURCHASE_CODE'),

    'item_id' => env('CODECANYON_ITEM_ID', '36422063'),

    'api_url' => 'https://api.envato.com/v3/market/author/sale',

    // Optional: server-side verification endpoint (recommended for production)
    'license_server_url' => env('LICENSE_SERVER_URL', 'https://verify.ayaantec.com/verify.php'),

    // Shared secret for validating signed tokens from license server
    'license_server_secret' => env('LICENSE_SERVER_SECRET', '8f3c1a6d2b9e4f70c1d8a5b6e7f2a9c1d4b8e0f1a2b3c4d5e6f7089a1b2c3d4e'),

    // License server timeout (seconds)
    'license_server_timeout' => env('LICENSE_SERVER_TIMEOUT', 10),

    // License token TTL from license server (seconds)
    'license_server_token_ttl' => env('LICENSE_SERVER_TOKEN_TTL', 86400),

    'grace_period_days' => 0,

    'verification_interval' => 86400, // 24 hours in seconds

    // Skip verification for local installations
    'skip_local_verification' => env('SKIP_LOCAL_VERIFICATION', true),

];
