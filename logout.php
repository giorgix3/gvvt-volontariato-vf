<?php

declare(strict_types=1);

/** Logout – invalidate session and redirect to login. */
$config = require __DIR__ . '/bootstrap.php';

session_set_cookie_params(['secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

$token = (string) ($_SESSION['vf_token'] ?? '');

if ($token !== '') {
    try {
        $client = new \Gvvt\Volontariato\VereinsfliegerClient(
            baseUrl: $config['vf_base_url'],
            appKey:  $config['vf_app_key'],
            cid:     $config['vf_cid'],
        );
        $client->setToken($token);
        $client->signOut();
    } catch (\RuntimeException) {
        // Token already expired – proceed to destroy session anyway
    }
}

session_destroy();
header('Location: index.php');
exit;
