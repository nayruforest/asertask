<?php
// Vue pour le Rapport d'Inventaire (Quotidien, Hebdomadaire ou Mensuel - Format Grille Excel)
// Variables passées par le contrôleur : $report, $periodType, $date, $week, $month, $startDate, $endDate,
// $prevDate, $nextDate, $prevWeek, $nextWeek, $prevMonth, $nextMonth, $weekNumber, $year

$isWeekly = ($periodType === 'weekly');
$isMonthly = ($periodType === 'monthly');

$daysFr = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
$monthsFr = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

$currentWeek = date('o-\WW');
$currentMonth = date('Y-m');

if ($isWeekly) {
    $startTs = strtotime($startDate);
    $endTs = strtotime($endDate);
    $formattedPeriod = "Semaine " . ($weekNumber ?? date('W', $startTs)) . " (" . ($year ?? date('o', $startTs)) . ") — Du " . 
        $daysFr[date('w', $startTs)] . " " . date('j', $startTs) . " " . $monthsFr[(int)date('n', $startTs)] . 
        " au " . 
        $daysFr[date('w', $endTs)] . " " . date('j', $endTs) . " " . $monthsFr[(int)date('n', $endTs)] . " " . date('Y', $endTs);
    $shortPeriod = "Semaine " . ($weekNumber ?? date('W', $startTs)) . " (du " . date('d/m', $startTs) . " au " . date('d/m/Y', $endTs) . ")";
} elseif ($isMonthly) {
    $startTs = strtotime($startDate);
    $endTs = strtotime($endDate);
    $monthLabel = $monthsFr[(int)date('n', $startTs)] . ' ' . date('Y', $startTs);
    $formattedPeriod = "Mois de " . $monthLabel . " — Du " .
        $daysFr[date('w', $startTs)] . " " . date('j', $startTs) . " au " .
        $daysFr[date('w', $endTs)] . " " . date('j', $endTs) . " " . $monthsFr[(int)date('n', $endTs)] . " " . date('Y', $endTs);
    $shortPeriod = $monthLabel . " (du " . date('d/m', $startTs) . " au " . date('d/m/Y', $endTs) . ")";
} else {
    $timestamp = strtotime($date);
    $formattedPeriod = "Journée du " . $daysFr[date('w', $timestamp)] . ' ' . date('j', $timestamp) . ' ' . $monthsFr[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    $shortPeriod = date('d/m/Y', $timestamp);
}

// Libellés dépendant du type de période
$labels = [
    'daily' => [
        'title' => 'QUOTIDIEN',
        'subtitle' => 'Inventaire Permanent',
        'kpiRevenue' => 'du Jour',
        'kpiSold' => "Aujourd'hui",
        'kpiTransactions' => 'Enregistrées',
        'initialSub' => '(Théorique)',
        'soldSub' => '(Qté Jour)',
        'totalSuffix' => '',
        'paymentTotal' => 'DU JOUR',
        'signatureRole' => 'Clôture',
        'footer' => 'de clôture quotidienne',
    ],
    'weekly' => [
        'title' => 'HEBDOMADAIRE',
        'subtitle' => 'Bilan Hebdomadaire',
        'kpiRevenue' => 'Hebdomadaire',
        'kpiSold' => 'sur la Semaine',
        'kpiTransactions' => 'de la Semaine',
        'initialSub' => '(Début Sem.)',
        'soldSub' => '(Qté Sem.)',
        'totalSuffix' => 'HEBDOMADAIRE',
        'paymentTotal' => 'SUR LA SEMAINE',
        'signatureRole' => 'Bilan Hebdo',
        'footer' => 'hebdomadaire',
    ],
    'monthly' => [
        'title' => 'MENSUEL',
        'subtitle' => 'Bilan Mensuel',
        'kpiRevenue' => 'Mensuel',
        'kpiSold' => 'sur le Mois',
        'kpiTransactions' => 'du Mois',
        'initialSub' => '(Début Mois)',
        'soldSub' => '(Qté Mois)',
        'totalSuffix' => 'MENSUEL',
        'paymentTotal' => 'SUR LE MOIS',
        'signatureRole' => 'Bilan Mensuel',
        'footer' => 'mensuel',
    ],
][$periodType] ?? [];

$products = $report['products'] ?? [];
$productsByCategory = $report['productsByCategory'] ?? [];
$totalSoldQty = $report['totalSoldQty'] ?? 0;
$totalRevenue = $report['totalRevenue'] ?? 0.0;
$totalTransactions = $report['totalTransactions'] ?? 0;
$payments = $report['payments'] ?? [];

$totalInitialStock = 0;
$totalCurrentStock = 0;
foreach ($products as $p) {
    $totalInitialStock += (int)($p['initial_stock'] ?? 0);
    $totalCurrentStock += (int)($p['current_stock'] ?? 0);
}
?>

<link rel="stylesheet" href="css/pos_report.css?v=<?= file_exists(__DIR__ . '/../../css/pos_report.css') ? filemtime(__DIR__ . '/../../css/pos_report.css') : time() ?>">

<!-- Barre d'outils interactive (visible à l'écran, masquée à l'impression) -->
<div class="report-screen-toolbar">
    <div class="report-toolbar-left">
        <a href="index.php?route=pos" class="report-back-btn" title="Revenir au point de vente">
            <i class="fa-solid fa-arrow-left"></i> <span>Point de vente</span>
        </a>
        <a href="index.php?route=pos-stock" class="report-back-btn" style="background: var(--report-white-a08);" title="Aller à la gestion des stocks">
            <i class="fa-solid fa-boxes-stacked"></i> <span>Stocks</span>
        </a>
        
        <!-- Commutateur Type de Rapport : Quotidien / Hebdomadaire / Mensuel -->
        <div class="report-period-pills" title="Choisir le type d'inventaire">
            <a href="index.php?route=pos-report&period_type=daily&date=<?= urlencode($date) ?>" 
               class="period-pill <?= $periodType === 'daily' ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-day"></i> <span>Quotidien</span>
            </a>
            <a href="index.php?route=pos-report&period_type=weekly&week=<?= urlencode($week) ?>" 
               class="period-pill <?= $isWeekly ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-week"></i> <span>Hebdomadaire</span>
            </a>
            <a href="index.php?route=pos-report&period_type=monthly&month=<?= urlencode($month) ?>" 
               class="period-pill <?= $isMonthly ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar"></i> <span>Mensuel</span>
            </a>
        </div>

        <!-- Formulaire de sélection de la période -->
        <form method="GET" action="index.php" class="report-period-control" id="report-filter-form">
            <input type="hidden" name="route" value="pos-report">
            <input type="hidden" name="period_type" value="<?= htmlspecialchars($periodType) ?>">

            <?php if ($periodType === 'daily'): ?>
                <!-- Sélecteur Quotidien -->
                <a href="index.php?route=pos-report&period_type=daily&date=<?= urlencode($prevDate) ?>" class="btn-period-nav" title="Jour précédent">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
                <label for="report-date"><i class="fa-regular fa-calendar"></i> Date :</label>
                <input type="date" id="report-date" name="date" class="report-date-input" value="<?= htmlspecialchars($date) ?>" onchange="this.form.submit()">
                <a href="index.php?route=pos-report&period_type=daily&date=<?= urlencode($nextDate) ?>" class="btn-period-nav" title="Jour suivant">
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
                <?php if ($date !== date('Y-m-d')): ?>
                    <a href="index.php?route=pos-report&period_type=daily&date=<?= date('Y-m-d') ?>" class="btn-period-quick" title="Aller à aujourd'hui">
                        Aujourd'hui
                    </a>
                <?php endif; ?>
            <?php elseif ($isWeekly): ?>
                <!-- Sélecteur Hebdomadaire -->
                <a href="index.php?route=pos-report&period_type=weekly&week=<?= urlencode($prevWeek) ?>" class="btn-period-nav" title="Semaine précédente">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
                <label for="report-week"><i class="fa-regular fa-calendar-days"></i> Semaine :</label>
                <input type="week" id="report-week" name="week" class="report-date-input" value="<?= htmlspecialchars($week) ?>" onchange="this.form.submit()">
                <a href="index.php?route=pos-report&period_type=weekly&week=<?= urlencode($nextWeek) ?>" class="btn-period-nav" title="Semaine suivante">
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
                <span class="report-week-range-badge" title="Intervalle couvert par la semaine">
                    du <?= date('d/m', strtotime($startDate)) ?> au <?= date('d/m', strtotime($endDate)) ?>
                </span>
                <?php if ($week !== $currentWeek): ?>
                    <a href="index.php?route=pos-report&period_type=weekly&week=<?= $currentWeek ?>" class="btn-period-quick" title="Aller à cette semaine">
                        Cette semaine
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <!-- Sélecteur Mensuel -->
                <a href="index.php?route=pos-report&period_type=monthly&month=<?= urlencode($prevMonth) ?>" class="btn-period-nav" title="Mois précédent">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
                <label for="report-month"><i class="fa-regular fa-calendar"></i> Mois :</label>
                <input type="month" id="report-month" name="month" class="report-date-input" value="<?= htmlspecialchars($month) ?>" onchange="this.form.submit()">
                <a href="index.php?route=pos-report&period_type=monthly&month=<?= urlencode($nextMonth) ?>" class="btn-period-nav" title="Mois suivant">
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
                <span class="report-week-range-badge" title="Intervalle couvert par le mois">
                    du <?= date('d/m', strtotime($startDate)) ?> au <?= date('d/m', strtotime($endDate)) ?>
                </span>
                <?php if ($month !== $currentMonth): ?>
                    <a href="index.php?route=pos-report&period_type=monthly&month=<?= $currentMonth ?>" class="btn-period-quick" title="Aller au mois en cours">
                        Ce mois-ci
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <noscript><button type="submit" class="btn-report-action" style="padding: 4px 8px; font-size: 11px;">OK</button></noscript>
        </form>
    </div>

    <div class="report-toolbar-right">
        <!-- Bouton Téléchargement Excel CSV avec la période active -->
        <a href="index.php?route=pos-report-export&period_type=<?= urlencode($periodType) ?>&date=<?= urlencode($date) ?>&week=<?= urlencode($week) ?>&month=<?= urlencode($month) ?>" 
           class="btn-report-action btn-report-export" 
           title="Télécharger le fichier CSV formaté pour Microsoft Excel">
            <i class="fa-solid fa-download"></i> <span>Exporter Excel (CSV)</span>
        </a>
        <button type="button" class="btn-report-action btn-report-print" onclick="window.print()" title="Imprimer ou enregistrer en PDF (A4 Paysage)">
            <i class="fa-solid fa-print"></i> <span>Imprimer la Grille</span>
        </button>
    </div>
</div>

<!-- Conteneur de la feuille Excel imprimable -->
<div class="excel-workbook">
    
    <!-- En-tête officiel de la feuille -->
    <header class="excel-sheet-header">
        <div class="excel-header-top">
            <div style="display: flex; align-items: center; gap: 16px;">
                <img src="css/images.png?v=<?= file_exists(__DIR__ . '/../../css/images.png') ? filemtime(__DIR__ . '/../../css/images.png') : time() ?>" alt="Logo ASER" class="report-brand-logo">
                <div>
                    <h1 class="excel-sheet-title">
                        <i class="fa-solid fa-table-cells"></i>
                        RAPPORT <?= $labels['title'] ?> D'INVENTAIRE ET DE CLÔTURE DE CAISSE
                    </h1>
                    <p class="excel-sheet-subtitle">
                        Association ASER — Système Point de Vente & <?= $labels['subtitle'] ?>
                    </p>
                </div>
            </div>
            <div class="excel-meta-box">
                <div><strong>Période :</strong> <?= htmlspecialchars($formattedPeriod) ?></div>
                <div><strong>Édité le :</strong> <?= date('d/m/Y à H:i') ?></div>
                <div><strong>Opérateur :</strong> <?= htmlspecialchars($_SESSION['user_name'] ?? 'Caisse POS') ?> (<?= htmlspecialchars($_SESSION['user_role'] ?? 'Bénévole') ?>)</div>
            </div>
        </div>
    </header>

    <!-- Résumé KPI style tableur -->
    <div class="excel-kpi-row">
        <div class="excel-kpi-card">
            <span class="excel-kpi-label">Chiffre d'Affaires <?= $labels['kpiRevenue'] ?></span>
            <span class="excel-kpi-value"><?= number_format($totalRevenue, 2, ',', ' ') ?> €</span>
        </div>
        <div class="excel-kpi-card kpi-accent">
            <span class="excel-kpi-label">Articles Vendus <?= $labels['kpiSold'] ?></span>
            <span class="excel-kpi-value"><?= number_format($totalSoldQty, 0, ',', ' ') ?> unités</span>
        </div>
        <div class="excel-kpi-card kpi-warning">
            <span class="excel-kpi-label">Références en Catalogue</span>
            <span class="excel-kpi-value"><?= count($products) ?> articles</span>
        </div>
        <div class="excel-kpi-card kpi-purple">
            <span class="excel-kpi-label">Transactions <?= $labels['kpiTransactions'] ?></span>
            <span class="excel-kpi-value"><?= $totalTransactions ?> ventes</span>
        </div>
    </div>

    <!-- Tableau Grille Excel -->
    <div class="excel-table-container">
        <table class="excel-table">
            <thead>
                <tr>
                    <th class="col-num">#</th>
                    <th class="col-id">Réf.</th>
                    <th class="text-left" style="min-width: 110px;">Catégorie</th>
                    <th class="text-left" style="min-width: 220px;">Désignation Produit</th>
                    <th class="col-price">Prix Unit.</th>
                    <th class="col-initial">Stock Initial<br><span class="col-sub"><?= $labels['initialSub'] ?></span></th>
                    <th class="col-sold">Ventes<br><span class="col-sub"><?= $labels['soldSub'] ?></span></th>
                    <th class="col-ca">C.A. Réalisé<br><span class="col-sub">(TTC)</span></th>
                    <th class="col-stock-sys">Stock Final<br><span class="col-sub">(Système)</span></th>
                    <th class="col-count-phys">Comptage Réel<br><span class="col-sub">(Physique)</span></th>
                    <th class="col-diff">Écart<br><span class="col-sub">(Phys - Sys)</span></th>
                    <th class="col-notes text-left">Observations / Émargement</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="12" class="text-center" style="padding: 24px; color: var(--report-text-muted);">
                            Aucun produit enregistré dans la base de données.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php 
                    $rowNumber = 1;
                    foreach ($productsByCategory as $categoryName => $catItems): 
                    ?>
                        <!-- Ligne séparatrice de catégorie style Excel -->
                        <tr class="excel-category-header">
                            <td class="col-num"><i class="fa-solid fa-folder-open" style="font-size: 10px;"></i></td>
                            <td colspan="11">
                                <strong>Catégorie : <?= htmlspecialchars($categoryName) ?></strong> 
                                <span style="font-weight: normal; font-size: 10px; margin-left: 8px;">(<?= count($catItems) ?> produit<?= count($catItems) > 1 ? 's' : '' ?>)</span>
                            </td>
                        </tr>

                        <?php foreach ($catItems as $item): ?>
                            <?php
                            $hasSales = (int)$item['qty_sold'] > 0;
                            $stockSys = (int)$item['current_stock'];
                            $stockClass = $stockSys <= 0 ? 'stock-out' : ($stockSys < 10 ? 'stock-low' : '');
                            ?>
                            <tr>
                                <td class="col-num"><?= $rowNumber++ ?></td>
                                <td class="col-id">#<?= $item['id'] ?></td>
                                <td class="text-left" style="color: var(--report-text-secondary); font-size: 11px;"><?= htmlspecialchars($item['category']) ?></td>
                                <td class="col-name text-left"><?= htmlspecialchars($item['name']) ?></td>
                                <td class="col-price"><?= number_format((float)$item['price'], 2, ',', ' ') ?> €</td>
                                <td class="col-initial"><?= $item['initial_stock'] ?></td>
                                <td class="col-sold <?= $hasSales ? 'has-sales' : '' ?>">
                                    <?= $hasSales ? '<strong>' . $item['qty_sold'] . '</strong>' : '-' ?>
                                </td>
                                <td class="col-ca">
                                    <?= $hasSales ? number_format((float)$item['revenue'], 2, ',', ' ') . ' €' : '-' ?>
                                </td>
                                <td class="col-stock-sys <?= $stockClass ?>">
                                    <?= $stockSys ?>
                                </td>
                                <td class="col-count-phys">
                                    <span class="phys-input-box"></span>
                                </td>
                                <td class="col-diff">
                                    <span class="diff-box"></span>
                                </td>
                                <td class="col-notes"></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <!-- Ligne de total général style tableur -->
                <tr class="excel-total-row">
                    <td class="col-num">∑</td>
                    <td colspan="3" class="col-total-label">
                        TOTAL GÉNÉRAL <?= $labels['totalSuffix'] ?> (<?= count($products) ?> références)
                    </td>
                    <td class="col-price">-</td>
                    <td class="col-initial"><?= $totalInitialStock ?></td>
                    <td class="col-sold" style="background-color: var(--report-success-soft-bg) !important; color: var(--report-success-soft-text) !important;">
                        <?= $totalSoldQty ?>
                    </td>
                    <td class="col-ca" style="background-color: var(--report-success-soft-bg) !important; color: var(--report-success-soft-text) !important;">
                        <?= number_format($totalRevenue, 2, ',', ' ') ?> €
                    </td>
                    <td class="col-stock-sys"><?= $totalCurrentStock ?></td>
                    <td class="col-count-phys"><span class="phys-input-box" style="border-style: solid;"></span></td>
                    <td class="col-diff"><span class="diff-box" style="border-bottom-width: 2px;"></span></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Section Bas de Page : Rapprochement Caisse & Validation -->
    <div class="excel-bottom-section">
        
        <!-- Tableau des encaissements par moyen de paiement -->
        <div class="excel-sub-box">
            <h3 class="excel-sub-box-title">
                <i class="fa-solid fa-cash-register"></i>
                RÉCAPITULATIF DES ENCAISSEMENTS (<?= htmlspecialchars($shortPeriod) ?>)
            </h3>
            <table class="excel-payment-table">
                <thead>
                    <tr>
                        <th>Mode de Paiement</th>
                        <th style="text-align: center;">Transactions</th>
                        <th style="text-align: right;">Total Encaissé (€)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><i class="fa-solid fa-credit-card" style="color: var(--report-info); width: 18px;"></i> Carte Bancaire (CB)</td>
                        <td style="text-align: center;"><?= $payments['CB']['count'] ?? 0 ?></td>
                        <td style="text-align: right; font-weight: 600;"><?= number_format((float)($payments['CB']['amount'] ?? 0), 2, ',', ' ') ?> €</td>
                    </tr>
                    <tr>
                        <td><i class="fa-solid fa-money-bill-wave" style="color: var(--report-success-icon); width: 18px;"></i> Espèces</td>
                        <td style="text-align: center;"><?= $payments['Especes']['count'] ?? 0 ?></td>
                        <td style="text-align: right; font-weight: 600;"><?= number_format((float)($payments['Especes']['amount'] ?? 0), 2, ',', ' ') ?> €</td>
                    </tr>
                    <tr>
                        <td><i class="fa-solid fa-shuffle" style="color: var(--report-purple-strong); width: 18px;"></i> Paiement Mixte</td>
                        <td style="text-align: center;"><?= $payments['Mixte']['count'] ?? 0 ?></td>
                        <td style="text-align: right; font-weight: 600;"><?= number_format((float)($payments['Mixte']['amount'] ?? 0), 2, ',', ' ') ?> €</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="total-pay-row">
                        <td><strong>TOTAL RECOLTÉ <?= $labels['paymentTotal'] ?></strong></td>
                        <td style="text-align: center;"><strong><?= $totalTransactions ?></strong></td>
                        <td style="text-align: right;"><strong><?= number_format($totalRevenue, 2, ',', ' ') ?> €</strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Encadré Validation & Signatures -->
        <div class="excel-sub-box">
            <h3 class="excel-sub-box-title">
                <i class="fa-solid fa-file-signature"></i>
                CONTRÔLE, RAPPROCHEMENT & SIGNATURES
            </h3>
            <div class="signatures-grid">
                <div class="signature-card">
                    <div class="signature-role">1. Responsable de Caisse / <?= $labels['signatureRole'] ?></div>
                    <div class="signature-fields">
                        <div>Nom : _______________________</div>
                        <div>Date & Heure : <?= date('d/m/Y') ?> à ____h____</div>
                    </div>
                    <div class="signature-area">Signature & Visa</div>
                </div>

                <div class="signature-card">
                    <div class="signature-role">2. Responsable Contrôle / Stock</div>
                    <div class="signature-fields">
                        <div>Nom : _______________________</div>
                        <div>Date & Heure : <?= date('d/m/Y') ?> à ____h____</div>
                    </div>
                    <div class="signature-area">Signature & Visa</div>
                </div>
            </div>
        </div>

    </div>

    <!-- Notice de bas de page -->
    <footer class="excel-footer-note">
        <span><i class="fa-solid fa-circle-info"></i> Document officiel <?= $labels['footer'] ?> généré par ASER Task POS. Conserver ce bordereau pour l'audit et le rapprochement comptable.</span>
        <span>Page 1 / 1</span>
    </footer>

</div>
