<?php

declare(strict_types=1);

/**
 * Shared HTML helper – renders a work-hours table.
 *
 * Expected variables provided by the including template:
 * @var list<\Gvvt\Volontariato\WorkHourRecord> $rows
 * @var float                                    $mandatoryValue
 */

$total = array_sum(array_map(static fn ($r) => $r->value, $rows));
$diff  = $total - $mandatoryValue;
$diffClass = $diff >= 0 ? 'positive' : 'negative';
?>
<table class="pure-table pure-table-bordered" style="width:100%;border-collapse:collapse">
    <thead>
        <tr>
            <th>Data</th>
            <th>Compito</th>
            <th>Attività</th>
            <th>Commento</th>
            <th style="text-align:right">Quantità (h)</th>
            <th style="text-align:right">Valore (Fr.)</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
        <tr>
            <td><?= htmlspecialchars($row->date, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td>
                <a target="_blank"
                   rel="noopener noreferrer"
                   href="https://vereinsflieger.de/member/profile/viewwh.php?whid=<?= $row->whid ?>">
                    <?= htmlspecialchars($row->jobText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </a>
            </td>
            <td><?= htmlspecialchars($row->categoryInfo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($row->comment, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td style="text-align:right"><?= number_format($row->decimalDuration, 2) ?></td>
            <td style="text-align:right"><?= number_format($row->value, 2) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr style="font-weight:bold">
            <td colspan="5">Totale</td>
            <td style="text-align:right">Fr. <?= number_format($total, 2) ?></td>
        </tr>
        <tr class="<?= $diffClass ?>">
            <td colspan="5">Differenza rispetto al dovuto (Fr. <?= number_format($mandatoryValue, 2) ?>)</td>
            <td style="text-align:right"><?= ($diff >= 0 ? '+' : '') . number_format($diff, 2) ?></td>
        </tr>
    </tfoot>
</table>
