<?php
// Vue pour le Point de Vente (POS)
// Variables disponibles: $productsByCategory, $recentSales, $stats
$paymentLabels = ['CB' => 'CB', 'Especes' => 'Espèces', 'Mixte' => 'Mixte'];
$periodLabels = ['all' => 'Toutes dates', 'today' => "Aujourd'hui", 'last_week' => '7 derniers jours', 'last_month' => '30 derniers jours'];
?>
<link rel="stylesheet" href="css/pos.css?v=<?= filemtime(__DIR__ . '/../../css/pos.css') ?>">

<div class="pos-layout">
    <!-- Catalogue -->
    <div class="pos-main">
        <header class="pos-header">
            <h1>Caisse</h1>
            <div class="stat-card" id="stat-today">Aujourd'hui
                <span class="stat-value"><?= number_format($stats['today'] ?? 0, 2, ',', ' ') ?> €</span>
            </div>
            <div class="stat-card" id="stat-month">Ce mois
                <span class="stat-value"><?= number_format($stats['month'] ?? 0, 2, ',', ' ') ?> €</span>
            </div>
        </header>

        <?php if (empty($productsByCategory)): ?>
            <p class="empty-state">Aucun produit disponible.</p>
        <?php endif; ?>
        <?php $categoryIndex = 0; ?>
        <?php foreach ($productsByCategory as $category => $catProducts): ?>
            <section class="category-block tone-<?= $categoryIndex++ % 5 ?>">
                <h2 class="category-title"><?= htmlspecialchars($category) ?></h2>
                <div class="products-grid">
                    <?php foreach ($catProducts as $product): ?>
                        <?php $stock = (int)$product['stock']; ?>
                        <button type="button" class="product-card" id="prod-card-<?= $product['id'] ?>" data-stock="<?= $stock ?>" <?= $stock <= 0 ? 'disabled' : '' ?>
                                onclick="addToCart(<?= $product['id'] ?>, <?= htmlspecialchars(json_encode($product['name']), ENT_QUOTES) ?>, <?= (float)$product['price'] ?>, parseInt(this.dataset.stock))">
                            <span class="product-name" title="<?= htmlspecialchars($product['name']) ?>"><?= htmlspecialchars($product['name']) ?></span>
                            <span class="product-meta">
                                <span class="product-price"><?= number_format($product['price'], 2, ',', ' ') ?> €</span>
                                <span class="product-stock"><?= $stock <= 0 ? 'Épuisé' : ($stock < 10 ? 'Reste ' . $stock : '') ?></span>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <aside class="pos-sidebar">
        <!-- Panier -->
        <div class="cart-container">
            <div class="cart-header">
                <h2>Panier</h2>
                <button type="button" class="btn-text-link" onclick="clearCart()">Vider</button>
            </div>
            <div class="cart-items" id="cart-items">
                <p class="empty-cart">Touchez un produit pour commencer.</p>
            </div>
            <div class="cart-total-row">
                <span>À payer</span>
                <span id="cart-total-display">0,00 €</span>
            </div>
            <div class="payment-methods" role="radiogroup" aria-label="Moyen de paiement">
                <?php foreach ($paymentLabels as $method => $label): ?>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="<?= $method ?>" <?= $method === 'CB' ? 'checked' : '' ?>><?= $label ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <button type="button" id="checkout-btn" class="btn btn-primary checkout-btn" onclick="processCheckout()" disabled>Encaisser</button>
        </div>

        <!-- Historique -->
        <section class="sales-history-section">
            <div class="sales-history-header">
                <h2>Dernières ventes</h2>
                <form action="index.php" method="GET" class="export-form" target="_blank">
                    <input type="hidden" name="route" value="pos-export">
                    <select name="period" class="export-select" id="sales-period-select" aria-label="Période">
                        <?php foreach ($periodLabels as $period => $label): ?>
                            <option value="<?= $period ?>" <?= ($selectedPeriod ?? 'all') === $period ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="payment_method" class="export-select" id="sales-payment-select" aria-label="Moyen de paiement">
                        <option value="all">Tous</option>
                        <?php foreach ($paymentLabels as $method => $label): ?>
                            <option value="<?= $method ?>" <?= ($selectedPayment ?? 'all') === $method ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($_SESSION['user_role_id'] <= 1): ?>
                        <button type="submit" class="btn btn-secondary" title="Exporter la sélection pour Excel">Exporter</button>
                    <?php endif; ?>
                </form>
            </div>
            <!-- Rempli par updateSalesList() -->
            <div class="sales-list" id="sales-list"></div>
        </section>
    </aside>
</div>

<!-- Modification d'une vente -->
<div id="edit-sale-modal" class="modal-overlay hidden">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Modifier la vente <span id="edit-sale-number">#0000</span></h3>
            <button type="button" class="modal-close" aria-label="Fermer" onclick="closeEditSaleModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="edit-sale-alert" class="alert alert-danger hidden"></div>

            <div class="edit-section">
                <span class="form-label">Moyen de paiement</span>
                <div class="payment-methods" role="radiogroup" aria-label="Moyen de paiement">
                    <?php foreach ($paymentLabels as $method => $label): ?>
                        <label class="payment-option">
                            <input type="radio" name="edit_payment_method" value="<?= $method ?>"><?= $label ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="edit-section">
                <span class="form-label">Articles</span>
                <div id="edit-sale-items-list"></div>
                <div class="edit-add-item-bar">
                    <select id="edit-add-product-select" class="form-control" aria-label="Article à ajouter"></select>
                    <button type="button" class="btn btn-secondary" onclick="addMissingItemToSale()">Ajouter</button>
                </div>
            </div>

            <div class="edit-sale-total-bar">
                <span>Nouveau total</span>
                <span class="edit-total-amount" id="edit-sale-total-display">0,00 €</span>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeEditSaleModal()">Annuler</button>
                <button type="button" class="btn btn-primary" id="btn-save-sale-edit" onclick="submitSaleUpdate()">Enregistrer</button>
            </div>
        </div>
    </div>
</div>

<script>
window.csrfToken = "<?= $_SESSION['csrf_token'] ?? '' ?>";
window.allProducts = <?= json_encode($allProducts ?? $products ?? [], JSON_HEX_TAG) ?>;
window.initialSales = <?= json_encode($recentSales ?? [], JSON_HEX_TAG) ?>;
</script>
<script src="js/pos.js?v=<?= filemtime(__DIR__ . '/../../js/pos.js') ?>"></script>
