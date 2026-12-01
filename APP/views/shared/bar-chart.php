<?php
$chartItems = $chartItems ?? [];
$chartMax = 0.0;
foreach ($chartItems as $chartItem) {
    $chartMax = max($chartMax, (float) ($chartItem['value'] ?? 0));
}
$chartLabels = [
    'CONTROLE_CONTINU' => 'Contrôle continu', 'EXAMEN' => 'Examen',
    'TP' => 'TP', 'TD' => 'TD', 'PROJET' => 'Projet',
    'RATTRAPAGE' => 'Rattrapage', 'AUTRE' => 'Autre',
];
?>
<section class="chart-card" aria-label="<?= htmlspecialchars($chartTitle, ENT_QUOTES, 'UTF-8') ?>">
    <header class="chart-card-header">
        <div><h3><?= htmlspecialchars($chartTitle, ENT_QUOTES, 'UTF-8') ?></h3>
        <?php if (!empty($chartSubtitle)): ?><p><?= htmlspecialchars($chartSubtitle, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?></div>
    </header>
    <?php if (!$chartItems): ?>
        <p class="chart-empty">Aucune donnée disponible pour cette période.</p>
    <?php else: ?>
        <div class="chart-bars" role="list">
            <?php foreach ($chartItems as $item):
                $value = (float) ($item['value'] ?? 0);
                $width = $chartMax > 0 ? min(100, ($value / $chartMax) * 100) : 0;
                $rawLabel = (string) ($item['label'] ?? '');
                $label = $chartLabels[$rawLabel] ?? $rawLabel;
            ?>
                <div class="chart-row" role="listitem">
                    <span class="chart-label" title="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="chart-track"><span class="chart-fill" style="width: <?= number_format($width, 2, '.', '') ?>%"></span></span>
                    <strong class="chart-value"><?= htmlspecialchars((string) $item['value'], ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
