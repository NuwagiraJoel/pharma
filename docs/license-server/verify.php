<?php

// Simple license verification endpoint.
// Deploy to verify.ayaantec.com and protect config.php.

header('Content-Type: application/json');

$configPath = __DIR__ . '/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    echo json_encode(['valid' => false, 'message' => 'License server misconfigured.']);
    exit;
}

$config = require $configPath;

function respond(array $data, int $status = 200): void
{
    // Always return 200 to keep client verification flow consistent.
    http_response_code(200);
    echo json_encode($data);
    exit;
}

function base64url(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function openDb(array $config): ?PDO
{
    $driver = (string) ($config['db_driver'] ?? 'mysql');

    if ($driver === 'sqlite') {
        $path = (string) ($config['sqlite_path'] ?? (__DIR__ . '/data/licenses.sqlite'));
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        try {
            $pdo = new PDO('sqlite:' . $path);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec('CREATE TABLE IF NOT EXISTS bindings (
                purchase_code_hash TEXT PRIMARY KEY,
                domain TEXT NULL,
                local_fingerprint TEXT NULL,
                updated_at INTEGER NOT NULL
            )');
            $pdo->exec('CREATE TABLE IF NOT EXISTS activations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                purchase_code_hash TEXT NOT NULL,
                domain TEXT NULL,
                local_fingerprint TEXT NULL,
                is_local INTEGER NOT NULL,
                ip TEXT NULL,
                user_agent TEXT NULL,
                created_at INTEGER NOT NULL
            )');
            return $pdo;
        } catch (Throwable $e) {
            return null;
        }
    }

    if ($driver !== 'mysql') {
        return null;
    }

    $host = (string) ($config['db_host'] ?? 'localhost');
    $port = (int) ($config['db_port'] ?? 3306);
    $name = (string) ($config['db_name'] ?? '');
    $user = (string) ($config['db_user'] ?? '');
    $pass = (string) ($config['db_pass'] ?? '');

    if ($name === '' || $user === '') {
        return null;
    }

    try {
        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $pdo->exec('CREATE TABLE IF NOT EXISTS bindings (
            purchase_code_hash VARCHAR(64) PRIMARY KEY,
            domain VARCHAR(255) NULL,
            local_fingerprint VARCHAR(255) NULL,
            updated_at INT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $pdo->exec('CREATE TABLE IF NOT EXISTS activations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            purchase_code_hash VARCHAR(64) NOT NULL,
            domain VARCHAR(255) NULL,
            local_fingerprint VARCHAR(255) NULL,
            is_local TINYINT(1) NOT NULL,
            ip VARCHAR(64) NULL,
            user_agent TEXT NULL,
            created_at INT NOT NULL,
            INDEX idx_code (purchase_code_hash),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        return $pdo;
    } catch (Throwable $e) {
        return null;
    }
}

function getBinding(PDO $pdo, string $codeHash): ?array
{
    $stmt = $pdo->prepare('SELECT purchase_code_hash, domain, local_fingerprint FROM bindings WHERE purchase_code_hash = :hash');
    $stmt->execute([':hash' => $codeHash]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function upsertBinding(PDO $pdo, string $codeHash, ?string $domain, ?string $fingerprint): void
{
    $now = time();
    $stmt = $pdo->prepare('INSERT INTO bindings (purchase_code_hash, domain, local_fingerprint, updated_at)
        VALUES (:hash, :domain, :fingerprint, :updated_at)
        ON DUPLICATE KEY UPDATE
            domain = VALUES(domain),
            local_fingerprint = VALUES(local_fingerprint),
            updated_at = VALUES(updated_at)');
    $stmt->execute([
        ':hash' => $codeHash,
        ':domain' => $domain,
        ':fingerprint' => $fingerprint,
        ':updated_at' => $now,
    ]);
}

function logActivation(PDO $pdo, string $codeHash, ?string $domain, ?string $fingerprint, bool $isLocal): void
{
    $stmt = $pdo->prepare('INSERT INTO activations (purchase_code_hash, domain, local_fingerprint, is_local, ip, user_agent, created_at)
        VALUES (:hash, :domain, :fingerprint, :is_local, :ip, :user_agent, :created_at)');
    $stmt->execute([
        ':hash' => $codeHash,
        ':domain' => $domain,
        ':fingerprint' => $fingerprint,
        ':is_local' => $isLocal ? 1 : 0,
        ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ':created_at' => time(),
    ]);
}

function readStore(string $path): array
{
    if (!is_file($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}

function writeStore(string $path, array $data): void
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($path, 'c+');
    if (!$fp) {
        return;
    }

    if (flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        fwrite($fp, json_encode($data));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: text/html; charset=utf-8');
    $configured = is_file($configPath);
    $status = $configured ? 'OK' : 'Missing config.php';
    echo '<!doctype html>';
    echo '<html><head><meta charset="utf-8"><title>License Server</title></head><body>';
    echo '<h2>License Server</h2>';
    echo '<p>Status: ' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p>Endpoint expects POST requests.</p>';
    echo '</body></html>';
    exit;
}

$purchaseCode = trim((string) ($_POST['purchase_code'] ?? ''));
if ($purchaseCode === '') {
    respond(['valid' => false, 'message' => 'Missing purchase code.'], 200);
}

$db = openDb($config);
if ($db === null) {
    respond(['valid' => false, 'message' => 'License database unavailable.'], 200);
}

// Reset bindings (manual)
if (($_POST['action'] ?? '') === 'reset') {
    $resetKey = (string) ($_POST['reset_key'] ?? '');
    if ($resetKey === '' || $resetKey !== ($config['reset_key'] ?? '')) {
        respond(['valid' => false, 'message' => 'Invalid reset key.'], 200);
    }

    $codeHash = hash('sha256', $purchaseCode);
    $stmt = $db->prepare('DELETE FROM bindings WHERE purchase_code_hash = :hash');
    $stmt->execute([':hash' => $codeHash]);

    respond(['valid' => true, 'message' => 'Bindings reset.']);
}

$itemId = (string) ($_POST['item_id'] ?? '');
$appUrl = trim((string) ($_POST['app_url'] ?? ''));
$host = strtolower(trim((string) ($_POST['host'] ?? '')));
$fingerprint = trim((string) ($_POST['fingerprint'] ?? ''));
$isLocal = ((string) ($_POST['is_local'] ?? '0')) === '1';

if ($host === '' && $appUrl !== '') {
    $host = strtolower(parse_url($appUrl, PHP_URL_HOST) ?? '');
}

// Allow test codes if configured (skip Envato verification).
$allowTestCodes = (bool) ($config['allow_test_codes'] ?? false);
$testCodes = $config['test_codes'] ?? [];
$isTestCode = $allowTestCodes && is_array($testCodes) && in_array($purchaseCode, $testCodes, true);

if (!$isTestCode) {
    // Envato verification
    $envatoToken = (string) ($config['envato_token'] ?? '');
    if ($envatoToken === '') {
        respond(['valid' => false, 'message' => 'Envato token missing.'], 200);
    }

    $envatoUrl = 'https://api.envato.com/v3/market/author/sale?code=' . urlencode($purchaseCode);
    $ch = curl_init($envatoUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $envatoToken,
        'User-Agent: PMS License Server',
    ]);
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        respond(['valid' => false, 'message' => 'Envato API error: ' . $error], 200);
    }

    $data = json_decode($response, true);
    if ($status !== 200 || !isset($data['sale'])) {
        $message = $data['error'] ?? $data['message'] ?? 'Invalid purchase code.';
        respond(['valid' => false, 'message' => $message], 200);
    }

    if ($itemId !== '' && isset($data['sale']['item']['id'])) {
        $purchasedItemId = (string) $data['sale']['item']['id'];
        if ($purchasedItemId !== $itemId) {
            respond(['valid' => false, 'message' => 'Purchase code does not match this product.'], 200);
        }
    }
}

$codeHash = hash('sha256', $purchaseCode);
$entry = getBinding($db, $codeHash);
$currentDomain = $entry['domain'] ?? null;
$currentFingerprint = $entry['local_fingerprint'] ?? null;

if ($isLocal) {
    if ($fingerprint === '') {
        respond(['valid' => false, 'message' => 'Missing local fingerprint.'], 200);
    }
    if (!empty($currentFingerprint) && $currentFingerprint !== $fingerprint) {
        respond(['valid' => false, 'message' => 'Local binding already used.'], 200);
    }
    $currentFingerprint = $fingerprint;
} else {
    if ($host === '') {
        respond(['valid' => false, 'message' => 'Missing host.'], 200);
    }
    if (!empty($currentDomain) && $currentDomain !== $host) {
        respond(['valid' => false, 'message' => 'Domain binding already used.'], 200);
    }
    $currentDomain = $host;
}

upsertBinding($db, $codeHash, $currentDomain, $currentFingerprint);
logActivation($db, $codeHash, $currentDomain, $currentFingerprint, $isLocal);

$payload = [
    'purchase_code_hash' => $codeHash,
    'host' => $host,
    'fingerprint' => $fingerprint,
    'is_local' => $isLocal ? 1 : 0,
    'exp' => time() + (int) ($config['token_ttl'] ?? 86400),
];

$payloadJson = json_encode($payload);
$signature = hash_hmac('sha256', $payloadJson, (string) ($config['secret'] ?? ''), true);
$token = base64url($payloadJson) . '.' . base64url($signature);

respond([
    'valid' => true,
    'message' => 'License verified.',
    'token' => $token,
    'expires_at' => $payload['exp'],
]);
