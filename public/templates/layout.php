<!DOCTYPE html>
<?php
declare(strict_types=1);

/**
 * Layout template for the personal dashboard (single-user view).
 *
 * Variables injected by dashboard.php:
 * @var string                                   $name
 * @var int                                      $year
 * @var string                                   $yearLinks   (HTML – safe)
 * @var array{pending:list<\Gvvt\Volontariato\WorkHourRecord>,
 *            accepted:list<\Gvvt\Volontariato\WorkHourRecord>,
 *            rejected:list<\Gvvt\Volontariato\WorkHourRecord>} $groups
 * @var float                                    $mandatoryValue
 */
?>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Volontariato GVVT <?= (int) $year ?></title>
    <link rel="stylesheet"
          href="https://unpkg.com/purecss@3.0.0/build/pure-min.css"
          crossorigin="anonymous">
    <style>
        body      { font-family:sans-serif; background:#f7f8fa; margin:0; padding:1rem; }
        .wrap     { max-width:960px; margin:0 auto; }
        h1        { font-size:1.4rem; color:#1f2328; }
        h3        { font-size:1rem; margin:1.5rem 0 .4rem; color:#57606a; }
        .positive { color:#15803d; }
        .negative { color:#b91c1c; }
        .info-box { background:#fff; border:1px solid #e5e7eb; border-radius:4px;
                    padding:1rem 1.25rem; margin-bottom:1.5rem;
                    font-size:.9rem; color:#1f2328; line-height:1.6; }
        .year-nav { margin:1rem 0; }
        tfoot tr  { background:#f7f8fa; }
        th        { background:#f0f4f8; }
        .logout   { float:right; font-size:.8rem; color:#57606a; }
    </style>
</head>
<body>
<div class="wrap">
    <div style="display:flex;justify-content:space-between;align-items:center">
        <h1>Volontariato GVVT <?= (int) $year ?> — <?= $name ?></h1>
        <a class="logout" href="logout.php">Esci</a>
    </div>

    <div class="year-nav"><?= $yearLinks ?></div>

    <div class="info-box">
        Caro socio, qui trovi il saldo attuale dei tuoi lavori volontariato.
        Come sai, ogni anno sei tenuto a prestare l'equivalente di
        <strong>Fr. <?= number_format($mandatoryValue, 2) ?>.-</strong>
        Qui vedi a colpo d'occhio quanto percepirai a fine anno in base alle attività
        da te effettuate e validate dal Capo Settore responsabile.
        <br><strong>Attenzione:</strong> il saldo addebito/accredito sul tuo conto finanziario
        Vereinsflieger avviene solo il 1. Gennaio e il 1. Giugno di ogni anno!
    </div>

    <?php if ($groups['accepted'] !== []): ?>
        <h3>✔ Ore Accettate</h3>
        <?php $rows = $groups['accepted']; require __DIR__ . '/hours_table.php'; ?>
    <?php endif; ?>

    <?php if ($groups['pending'] !== []): ?>
        <h3>⏳ Ore Inserite (in attesa di validazione)</h3>
        <?php $rows = $groups['pending']; require __DIR__ . '/hours_table.php'; ?>
    <?php endif; ?>

    <?php if ($groups['rejected'] !== []): ?>
        <h3>✘ Ore Rifiutate</h3>
        <?php $rows = $groups['rejected']; require __DIR__ . '/hours_table.php'; ?>
    <?php endif; ?>

    <?php if ($groups['accepted'] === [] && $groups['pending'] === [] && $groups['rejected'] === []): ?>
        <p style="color:#57606a">Nessuna attività registrata per l'anno <?= (int) $year ?>.</p>
    <?php endif; ?>
</div>
</body>
</html>
