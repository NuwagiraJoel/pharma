<?php

session_start();

if (!isset($_SESSION['lic_admin'])) {
    header('Location: /admin/login.php');
    exit;
}

$configPath = dirname(__DIR__) . '/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    echo 'License server misconfigured.';
    exit;
}

$config = require $configPath;
$host = (string) ($config['db_host'] ?? 'localhost');
$port = (int) ($config['db_port'] ?? 3306);
$name = (string) ($config['db_name'] ?? '');
$user = (string) ($config['db_user'] ?? '');
$pass = (string) ($config['db_pass'] ?? '');

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Database unavailable.';
    exit;
}

$totalBindings = (int) $pdo->query('SELECT COUNT(*) FROM bindings')->fetchColumn();
$totalActivations = (int) $pdo->query('SELECT COUNT(*) FROM activations')->fetchColumn();
$uniqueCodes = (int) $pdo->query('SELECT COUNT(DISTINCT purchase_code_hash) FROM bindings')->fetchColumn();
$localBindings = (int) $pdo->query('SELECT COUNT(*) FROM bindings WHERE local_fingerprint IS NOT NULL')->fetchColumn();
$domainBindings = (int) $pdo->query('SELECT COUNT(*) FROM bindings WHERE domain IS NOT NULL')->fetchColumn();

$logs = $pdo->query('SELECT purchase_code_hash, domain, local_fingerprint, is_local, ip, user_agent, created_at
    FROM activations ORDER BY created_at DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);

function formatTime($ts): string
{
    return date('Y-m-d H:i:s', (int) $ts);
}

function shortHash(string $hash): string
{
    return substr($hash, 0, 10) . '...';
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>License Dashboard</title>
    <style>
        body{font-family:Arial, sans-serif; background:#0b1220; color:#e9eefc; margin:0; padding:30px;}
        .top{display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;}
        .card{background:#0f1b33; border:1px solid #1b2a4b; border-radius:12px; padding:16px;}
        .grid{display:grid; gap:12px; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); margin-bottom:16px;}
        .stat{padding:14px; border-radius:10px; background:#071023; border:1px solid #1b2a4b;}
        .stat h3{margin:0; font-size:12px; color:#9fb0d0;}
        .stat p{margin:6px 0 0; font-size:20px;}
        table{width:100%; border-collapse:collapse; font-size:12px;}
        th,td{border-bottom:1px solid #1b2a4b; padding:8px; text-align:left; vertical-align:top;}
        th{color:#9fb0d0; font-weight:600;}
        a{color:#6aa6ff; text-decoration:none;}
        .tag{display:inline-block; padding:2px 6px; border-radius:6px; background:#1b2a4b; font-size:11px;}
    </style>
</head>
<body>
    <div class="top">
        <h2>License Dashboard</h2>
        <a href="/admin/logout.php">Logout</a>
    </div>

    <div class="grid">
        <div class="stat"><h3>Total Bindings</h3><p><?php echo $totalBindings; ?></p></div>
        <div class="stat"><h3>Total Activations</h3><p><?php echo $totalActivations; ?></p></div>
        <div class="stat"><h3>Unique Codes</h3><p><?php echo $uniqueCodes; ?></p></div>
        <div class="stat"><h3>Local Bindings</h3><p><?php echo $localBindings; ?></p></div>
        <div class="stat"><h3>Domain Bindings</h3><p><?php echo $domainBindings; ?></p></div>
    </div>

    <div class="card">
        <h3>Recent Activations</h3>
        <table>
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Type</th>
                    <th>Purchase Code</th>
                    <th>Domain</th>
                    <th>Local Fingerprint</th>
                    <th>IP</th>
                    <th>User Agent</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars(formatTime($row['created_at']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><span class="tag"><?php echo $row['is_local'] ? 'local' : 'domain'; ?></span></td>
                        <td><?php echo htmlspecialchars(shortHash($row['purchase_code_hash']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) $row['domain'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) $row['local_fingerprint'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) $row['ip'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) $row['user_agent'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
