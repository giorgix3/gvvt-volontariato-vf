<?php

declare(strict_types=1);

/** @var array<string, mixed> $config */
$config = require __DIR__ . '/bootstrap.php';

session_set_cookie_params(['secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

// ── Guard: only admin UIDs ────────────────────────────────────────────────────
$token     = (string) ($_SESSION['vf_token'] ?? '');
$sessionUid = (int) ($_SESSION['vf_uid'] ?? 0);

if ($token === '' || !in_array($sessionUid, $config['admin_uids'], strict: true)) {
    header('Location: index.php');
    exit;
}

use Gvvt\Volontariato\VereinsfliegerClient;
use Gvvt\Volontariato\WorkHourService;

$currentYear = (int) date('Y');
$year        = (int) filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
if ($year < 2000 || $year > $currentYear) {
    $year = $currentYear;
}

$memberRows = [];

try {
    $client = new VereinsfliegerClient(
        baseUrl: $config['vf_base_url'],
        appKey:  $config['vf_app_key'],
        cid:     $config['vf_cid'],
    );
    $client->setToken($token);

    $categories = $client->getWorkHourCategories();
    $members    = $client->getMembers();
    $service    = new WorkHourService();

    foreach ($members as $member) {
        $uid        = (int) ($member['uid'] ?? 0);
        $rawHours   = $client->getWorkHoursForUser($uid, $year);
        $groups     = $service->groupByStatus($categories, $rawHours);
        $mandatory  = (float) ($member['whtodo'] ?? $config['mandatory_value']);

        if ($groups['pending'] !== [] || $groups['accepted'] !== []) {
            $memberRows[] = [
                'name'      => ($member['firstname'] ?? '') . ' ' . ($member['lastname'] ?? ''),
                'groups'    => $groups,
                'mandatory' => $mandatory,
            ];
        }
    }
} catch (\RuntimeException $e) {
    session_destroy();
    header('Location: index.php?expired=1');
    exit;
}

// ── Year-navigation links ──────────────────────────────────────────────────────
$yearLinks = '';
for ($i = 0; $i < 3; $i++) {
    $y    = $currentYear - $i;
    $sel  = $y === $year ? ' class="pure-button-active"' : '';
    $yearLinks .= '<a href="overview.php?year=' . $y . '" class="pure-button"' . $sel . '>' . $y . '</a> ';
}

require __DIR__ . '/templates/overview_layout.php';
