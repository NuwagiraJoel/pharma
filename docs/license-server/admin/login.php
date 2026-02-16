<?php

session_start();

$configPath = dirname(__DIR__) . '/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    echo 'License server misconfigured.';
    exit;
}

$config = require $configPath;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim((string) ($_POST['username'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');

    $validUser = $config['admin_user'] ?? '';
    $validHash = $config['admin_pass_hash'] ?? '';

    if ($user !== '' && $validHash !== '' && hash_equals($validUser, $user) && password_verify($pass, $validHash)) {
        $_SESSION['lic_admin'] = $user;
        header('Location: /admin/index.php');
        exit;
    }

    $error = 'Invalid credentials.';
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>License Server Login</title>
    <style>
        body{font-family:Arial, sans-serif; background:#0b1220; color:#e9eefc; margin:0; padding:40px;}
        .card{max-width:420px; margin:0 auto; background:#0f1b33; padding:22px; border-radius:12px; border:1px solid #1b2a4b;}
        h2{margin:0 0 12px;}
        label{display:block; margin:10px 0 6px; font-size:14px;}
        input{width:100%; padding:10px; border-radius:8px; border:1px solid #1b2a4b; background:#071023; color:#e9eefc;}
        button{margin-top:14px; width:100%; padding:10px; border-radius:8px; border:1px solid #1b2a4b; background:#1b2a4b; color:#e9eefc; cursor:pointer;}
        .error{color:#ff6b6b; font-size:13px;}
    </style>
</head>
<body>
    <div class="card">
        <h2>License Server</h2>
        <p>Admin Login</p>
        <?php if ($error !== ''): ?>
            <p class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form method="post" action="">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" required>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required>
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>
