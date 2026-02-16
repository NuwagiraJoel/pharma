<?php

return [
    // Envato personal token (read from file outside web root when possible)
    'envato_token' => 'YOUR_ENVATO_TOKEN',

    // CodeCanyon item ID
    'item_id' => '36422063',

    // Shared secret used to sign tokens (keep private)
    'secret' => 'CHANGE_THIS_SECRET',

    // Token TTL (seconds)
    'token_ttl' => 86400,

    // Database driver: mysql
    'db_driver' => 'mysql',
    'db_host' => 'localhost',
    'db_port' => 3306,
    'db_name' => 'license_db',
    'db_user' => 'license_user',
    'db_pass' => 'CHANGE_THIS_DB_PASSWORD',
    // Optional sqlite path (used only when db_driver = sqlite)
    'sqlite_path' => __DIR__ . '/data/licenses.sqlite',

    // Optional: allow test codes (skip Envato verification)
    'allow_test_codes' => false,
    'test_codes' => [
        // 'TEST-CODE-REDACT',
    ],

    // Admin dashboard credentials
    'admin_user' => 'admin',
    // Generate hash: php -r "echo password_hash('your_password', PASSWORD_DEFAULT);"
    'admin_pass_hash' => 'CHANGE_THIS_HASH',

    // Optional: reset key to clear bindings
    'reset_key' => 'CHANGE_THIS_RESET_KEY',
];
