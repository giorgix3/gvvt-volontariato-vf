<!DOCTYPE html>
<?php
declare(strict_types=1);

/**
 * Layout template for the admin overview (all members).
 *
 * Variables injected by overview.php:
 * @var int    $year
 * @var string $yearLinks  (HTML – safe)
 * @var list<array{name:string, groups:array, mandatory:float}> $memberRows
 */
?>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Overview Volontariato GVVT <?= (int) $year ?></title>
    <link rel="stylesheet"
          href="https://unpkg.com/purecss@3.0.0/build/pure-min.css"
          crossorigin="anonymous">
    <style>
        body      { font-family:sans-serif; background:#f7f8fa; margin:0; padding:1rem; }
        .wrap     { max-width:1100px; margin:0 auto; }
        h1        { font-size:1.4rem; color:#1f2328; }
        h2        { font-size:1.1rem; margin:2rem 0 .4rem; border-top:1px solid #e5e7eb; padding-top:1rem; }
        h3        { font-size:.95rem; margin:.75rem 0 .25rem; color:#57606a; }
        .positive { color:#15803d; }
        .negative { color:#b91c1c; }
        .year-nav { margin:1rem 0; }
        tfoot tr  { background:#f7f8fa; }
        th        { background:#f0f4f8; }
        .logout   { float:right; font-size:.8rem; color:#57606a; }
    </style>
</head>
<body>
<div class="wrap">
    <div style="display:flex;justify-content:space-between;align-items:center">
        <h1>Overview Volontariato GVVT <?= (int) $year ?></h1>
        <a class="logout" href="logout.php">Esci</a>
    </div>

    <div class="year-nav"><?= $yearLinks ?></div>

    <?php foreach ($memberRows as $member): ?>
        <h2><?= htmlspecialchars($member['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>

        <?php if ($member['groups']['accepted'] !== []): ?>
            <h3>✔ Ore Accettate</h3>
            <?php
                $rows = $member['groups']['accepted'];
                $mandatoryValue = $member['mandatory'];
                require __DIR__ . '/hours_table.php';
            ?>
        <?php endif; ?>

        <?php if ($member['groups']['pending'] !== []): ?>
            <h3>⏳ Ore Inserite</h3>
            <?php
                $rows = $member['groups']['pending'];
                $mandatoryValue = $member['mandatory'];
                require __DIR__ . '/hours_table.php';
            ?>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if ($memberRows === []): ?>
        <p style="color:#57606a">Nessun socio con attività registrate per il <?= (int) $year ?>.</p>
    <?php endif; ?>
</div>
</body>
</html>
