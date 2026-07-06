<?php

declare(strict_types=1);

/** @var array<string, mixed> $config */
$config = require __DIR__ . '/bootstrap.php';

session_set_cookie_params(['secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

// ── Guard: require a valid session token ─────────────────────────────────────
$token = (string) ($_SESSION['vf_token'] ?? '');
if ($token === '') {
    header('Location: index.php');
    exit;
}

use Gvvt\Volontariato\VereinsfliegerClient;
use Gvvt\Volontariato\WorkHourService;
use Gvvt\Volontariato\WorkHourStatus;

// ── Year selection ────────────────────────────────────────────────────────────
$currentYear = (int) date('Y');
$year        = (int) filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
if ($year < 2000 || $year > $currentYear) {
    $year = $currentYear;
}

// ── Load data ─────────────────────────────────────────────────────────────────
$errorMsg = '';
$me       = [];
$groups   = ['pending' => [], 'accepted' => [], 'rejected' => []];

try {
    $client = new VereinsfliegerClient(
        baseUrl: $config['vf_base_url'],
        appKey:  $config['vf_app_key'],
        cid:     $config['vf_cid'],
    );
    $client->setToken($token);

    $me         = $client->getMe();
    $uid        = (int) ($me['uid'] ?? 0);
    $categories = $client->getWorkHourCategories();
    $rawHours   = $client->getWorkHoursForUser($uid, $year);

    $service = new WorkHourService();
    $groups  = $service->groupByStatus($categories, $rawHours);
} catch (\RuntimeException $e) {
    // Token expired – send back to login
    session_destroy();
    header('Location: index.php?expired=1');
    exit;
}

$name             = htmlspecialchars(
    ($me['firstname'] ?? '') . ' ' . ($me['lastname'] ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
);
$mandatoryValue   = $config['mandatory_value'];

// ── Year-navigation links ──────────────────────────────────────────────────────
$yearLinks = '';
for ($i = 0; $i < 3; $i++) {
    $y    = $currentYear - $i;
    $sel  = $y === $year ? ' class="pure-button-active"' : '';
    $yearLinks .= '<a href="dashboard.php?year=' . $y . '" class="pure-button"' . $sel . '>' . $y . '</a> ';
}

require __DIR__ . '/templates/layout.php';
