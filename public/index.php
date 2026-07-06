<?php

declare(strict_types=1);

/** @var array<string, mixed> $config */
$config = require __DIR__ . '/bootstrap.php';

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

use Gvvt\Volontariato\VereinsfliegerClient;

$error = '';

// ── Handle login form submission ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) filter_input(INPUT_POST, 'username', FILTER_DEFAULT));
    $password = (string) filter_input(INPUT_POST, 'password', FILTER_DEFAULT);

    if ($username === '' || $password === '') {
        $error = 'Inserisci email e password.';
    } else {
        try {
            $client = new VereinsfliegerClient(
                baseUrl: $config['vf_base_url'],
                appKey:  $config['vf_app_key'],
                cid:     $config['vf_cid'],
            );
            $client->signIn($username, $password);

            $me  = $client->getMe();
            $uid = (int) ($me['uid'] ?? 0);

            // Store token in session – never store raw password
            $_SESSION['vf_token'] = $client->getToken();
            $_SESSION['vf_uid']   = $uid;

            // Redirect to the appropriate view
            $isAdmin = in_array($uid, $config['admin_uids'], strict: true);
            $dest    = $isAdmin ? 'overview.php' : 'dashboard.php';

            header('Location: ' . $dest);
            exit;
        } catch (\RuntimeException $e) {
            $error = 'Credenziali non valide. Riprova.';
        }
    }
}

// ── If already logged in, bounce to dashboard ────────────────────────────────
if (isset($_SESSION['vf_token'])) {
    $isAdmin = in_array((int) ($_SESSION['vf_uid'] ?? 0), $config['admin_uids'], strict: true);
    header('Location: ' . ($isAdmin ? 'overview.php' : 'dashboard.php'));
    exit;
}

$errorHtml = htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Volontariato GVVT – Login</title>
    <link rel="stylesheet"
          href="https://unpkg.com/purecss@3.0.0/build/pure-min.css"
          crossorigin="anonymous">
    <style>
        body          { background:#f7f8fa; display:flex; justify-content:center;
                        align-items:center; min-height:100vh; margin:0; font-family:sans-serif; }
        .login-card   { background:#fff; padding:2rem 2.5rem; border-radius:6px;
                        border:1px solid #e5e7eb; width:100%; max-width:380px; }
        .login-card h1{ font-size:1.2rem; margin:0 0 .25rem; color:#1f2328; text-align:center; }
        .login-card .logo { display:block; margin:.5rem auto 1.5rem; height:64px; }
        .error        { color:#b91c1c; font-size:.85rem; margin-bottom:.75rem; }
        label         { display:block; font-size:.85rem; color:#57606a; margin-bottom:.2rem; }
        input[type=text],
        input[type=password]{ width:100%; box-sizing:border-box; padding:.45rem .6rem;
                              border:1px solid #d0d7de; border-radius:4px; font-size:.95rem; }
        input:focus   { outline:none; border-color:#3b82d4; box-shadow:0 0 0 3px rgba(59,130,212,.15); }
        .pure-button-primary { margin-top:1rem; width:100%; }
        .forgot       { display:block; text-align:center; font-size:.8rem; margin-top:.75rem;
                        color:#57606a; }
    </style>
</head>
<body>
<div class="login-card">
    <h1>Ore Volontariato GVVT</h1>
    <img class="logo"
         src="https://gvvt.ch/wp-content/uploads/2017/03/gvvt_logo.png"
         alt="Logo GVVT">

    <?php if ($errorHtml !== ''): ?>
        <p class="error"><?= $errorHtml ?></p>
    <?php endif; ?>

    <form method="post" action="" novalidate>
        <div style="margin-bottom:.75rem">
            <label for="username">Email</label>
            <input type="text" id="username" name="username"
                   placeholder="email@esempio.ch"
                   autocomplete="username"
                   required autofocus>
        </div>
        <div>
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   placeholder="••••••••"
                   autocomplete="current-password"
                   required>
        </div>
        <button type="submit" class="pure-button pure-button-primary">Accedi</button>
    </form>
    <a class="forgot" href="https://vereinsflieger.de/PasswortAnfordern">
        Password dimenticata?
    </a>
</div>
</body>
</html>
