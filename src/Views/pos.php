<?php
// Vue pour le Point de Vente (POS)
// Variables disponibles: $productsByCategory, $recentSales, $stats
?>
<link rel="stylesheet" href="css/pos.css?v=<?= file_exists(__DIR__ . '/../../css/pos.css') ? filemtime(__DIR__ . '/../../css/pos.css') : time() ?>">
<style>
/* Verrouillage plein écran de la vue POS sans scroll global */
html, body.pos-page {
    height: 100vh !important;
    max-height: 100vh !important;
    overflow: hidden !important;
}
body.pos-page .app-header {
    height: 56px !important;
    flex-shrink: 0 !important;
}
body.pos-page .main-content {
    max-width: 100% !important;
    padding: 12px 18px !important;
    height: calc(100vh - 56px) !important;
    max-height: calc(100vh - 56px) !important;
    box-sizing: border-box !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
}
.app-footer {
    display: none !important;
}
</style>

<div class="pos-layout">
    <!-- Main Content: Stats & History -->
    <div class="pos-main">
        <header class="pos-header">
            <div class="pos-title-area">
                <a href="index.php?route=dashboard" class="back-btn" title="Retour au tableau de bord des tâches"><i class="fa-solid fa-arrow-left"></i></a>
                <img src="css/images.png?v=<?= file_exists(__DIR__ . '/../../css/images.png') ? filemtime(__DIR__ . '/../../css/images.png') : time() ?>" alt="Logo ASER" class="pos-brand-logo">
                <h1><span class="pos-title-main">Point de Vente</span> <span class="pos-title-sub">ASER</span></h1>
            </div>
            <div class="pos-stats">
                <div class="stat-card" id="stat-today">
                    <div class="stat-icon"><i class="fa-solid fa-calendar-day"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">Aujourd'hui</span>
                        <span class="stat-value"><?= number_format($stats['today'] ?? 0, 2, ',', ' ') ?> €</span>
                    </div>
                </div>
                <div class="stat-card" id="stat-month">
                    <div class="stat-icon"><i class="fa-solid fa-calendar-days"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">Ce Mois</span>
                        <span class="stat-value"><?= number_format($stats['month'] ?? 0, 2, ',', ' ') ?> €</span>
                    </div>
                </div>
            </div>
        </header>

        <section class="products-section">
            <h2><i class="fa-solid fa-box-open"></i> Catalogue Produits</h2>
            <?php if (empty($productsByCategory)): ?>
                <div class="empty-state">
                    <i class="fa-solid fa-ghost"></i>
                    <p>Aucun produit disponible.</p>
                </div>
            <?php else: ?>
                <div class="categories-container">
                    <?php foreach ($productsByCategory as $category => $catProducts): ?>
                        <div class="category-block">
                            <h3 class="category-title"><?= htmlspecialchars($category) ?></h3>
                            <div class="products-grid">
                                <?php foreach ($catProducts as $product): ?>
                                    <?php 
                                    $isOutOfStock = $product['stock'] <= 0;
                                    $isLowStock = !$isOutOfStock && $product['stock'] < 10;
                                    $cardClass = $isOutOfStock ? 'out-of-stock' : ($isLowStock ? 'low-stock' : '');
                                    ?>
                                    <div class="product-card <?= $cardClass ?>" 
                                         id="prod-card-<?= $product['id'] ?>"
                                         data-stock="<?= $product['stock'] ?>"
                                         onclick="if(!this.classList.contains('out-of-stock')) addToCart(<?= $product['id'] ?>, '<?= htmlspecialchars(addslashes($product['name'])) ?>', <?= $product['price'] ?>, parseInt(this.getAttribute('data-stock')))">
                                        <div class="product-info">
                                            <span class="product-name"><?= htmlspecialchars($product['name']) ?></span>
                                            <div class="product-meta-row" style="display: flex; flex-direction: column; gap: 4px;">
                                                <span class="product-price"><?= number_format($product['price'], 2, ',', ' ') ?> €</span>
                                                <span class="product-stock">
                                                    <?php if ($isOutOfStock): ?>
                                                        <span class="stock-badge badge-out"><i class="fa-solid fa-triangle-exclamation"></i> Rupture</span>
                                                    <?php elseif ($isLowStock): ?>
                                                        <span class="stock-badge badge-low"><i class="fa-solid fa-circle-exclamation"></i> Restant : <?= $product['stock'] ?></span>
                                                    <?php else: ?>
                                                        <span class="stock-badge badge-ok"><i class="fa-solid fa-circle-check"></i> En stock : <?= $product['stock'] ?></span>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        </div>
                                        <button class="add-btn" <?= $isOutOfStock ? 'disabled' : '' ?>><i class="fa-solid fa-plus"></i></button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>

    <!-- Sidebar: Cart Form (Permanent) -->
    <aside class="pos-sidebar">
        <div class="cart-container">
            <div class="cart-header">
                <h2><i class="fa-solid fa-cart-shopping"></i> Panier Actuel</h2>
                <button id="clear-cart-btn" title="Vider le panier" onclick="clearCart()"><i class="fa-solid fa-trash-can"></i></button>
            </div>

            <!-- Bloc Total & Encaissement au-dessus -->
            <div class="cart-footer">
                <div class="cart-total-row">
                    <span>Total à payer</span>
                    <span id="cart-total-display">0,00 €</span>
                </div>

                <div class="payment-methods">
                    <label class="payment-option cb">
                        <input type="radio" name="payment_method" value="CB" checked>
                        <div class="option-content">
                            <i class="fa-solid fa-credit-card"></i>
                            <span>CB</span>
                        </div>
                    </label>
                    <label class="payment-option especes">
                        <input type="radio" name="payment_method" value="Especes">
                        <div class="option-content">
                            <i class="fa-solid fa-coins"></i>
                            <span>Espèces</span>
                        </div>
                    </label>
                    <label class="payment-option mixte">
                        <input type="radio" name="payment_method" value="Mixte">
                        <div class="option-content">
                            <i class="fa-solid fa-money-bill-transfer"></i>
                            <span>Mixte</span>
                        </div>
                    </label>
                </div>

                <button id="checkout-btn" class="checkout-btn" onclick="processCheckout()" disabled>
                    <span class="btn-text">Encaisser</span>
                    <span class="btn-price" id="checkout-btn-price">0,00 €</span>
                </button>
            </div>
            
            <!-- Liste des éléments du panier (affichés vers le bas) -->
            <div class="cart-items" id="cart-items">
                <div class="empty-cart">
                    <i class="fa-solid fa-basket-shopping"></i>
                    <p>Le panier est vide</p>
                    <span>Sélectionnez des produits à gauche</span>
                </div>
            </div>
        </div>
    </aside>

    <section class="sales-history-section">
        <div class="sales-history-header">
            <h2><i class="fa-solid fa-clock-rotate-left"></i> Historique des Ventes</h2>
            <form action="index.php" method="GET" class="export-form" target="_blank" style="display: inline-flex; align-items: center; gap: 6px; flex-wrap: nowrap;">
                <input type="hidden" name="route" value="pos-export">
                <select name="period" class="export-select" id="sales-period-select" onchange="filterSalesHistory()" title="Filtrer par période">
                    <option value="all" <?= ($selectedPeriod ?? 'all') === 'all' ? 'selected' : '' ?>>Tout l'historique</option>
                    <option value="today" <?= ($selectedPeriod ?? '') === 'today' ? 'selected' : '' ?>>Aujourd'hui</option>
                    <option value="last_week" <?= ($selectedPeriod ?? '') === 'last_week' ? 'selected' : '' ?>>7 derniers jours</option>
                    <option value="last_month" <?= ($selectedPeriod ?? '') === 'last_month' ? 'selected' : '' ?>>30 derniers jours</option>
                </select>
                <select name="payment_method" class="export-select" id="sales-payment-select" onchange="filterSalesHistory()" title="Filtrer par type de paiement">
                    <option value="all" <?= ($selectedPayment ?? 'all') === 'all' ? 'selected' : '' ?>>Tout</option>
                    <option value="CB" <?= ($selectedPayment ?? '') === 'CB' ? 'selected' : '' ?>>CB</option>
                    <option value="Especes" <?= ($selectedPayment ?? '') === 'Especes' ? 'selected' : '' ?>>Espèces</option>
                    <option value="Mixte" <?= ($selectedPayment ?? '') === 'Mixte' ? 'selected' : '' ?>>Mixte</option>
                </select>
                <button type="submit" class="export-btn" title="Exporter en Excel/CSV">
                    <i class="fa-solid fa-file-excel"></i>
                </button>
            </form>
        </div>
        <div class="sales-list" id="sales-list">
            <?php if (empty($recentSales)): ?>
                <p class="text-muted">Aucune vente enregistrée sur cette sélection.</p>
            <?php else: ?>
                <?php foreach ($recentSales as $sale): ?>
                    <div class="sale-item" id="sale-item-<?= $sale['id'] ?>">
                        <div class="sale-header">
                            <div class="sale-header-info">
                                <span class="sale-id">#<?= str_pad((string)$sale['id'], 4, '0', STR_PAD_LEFT) ?></span>
                                <span class="sale-time"><?= date('H:i - d/m', strtotime($sale['created_at'])) ?></span>
                            </div>
                            <button type="button" class="btn-edit-sale" onclick="openEditSaleModal(<?= $sale['id'] ?>)" title="Modifier cette vente">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                        </div>
                        <div class="sale-body">
                            <ul class="sale-products">
                                <?php foreach ($sale['items'] as $item): ?>
                                    <li><?= $item['quantity'] ?>x <?= htmlspecialchars($item['product_name']) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <div class="sale-summary">
                                <span class="sale-method badge-<?= strtolower($sale['payment_method']) ?>"><i class="fa-solid <?= $sale['payment_method'] === 'CB' ? 'fa-credit-card' : ($sale['payment_method'] === 'Especes' ? 'fa-coins' : 'fa-money-bill-transfer') ?>"></i> <?= $sale['payment_method'] ?></span>
                                <span class="sale-total"><?= number_format($sale['total_amount'], 2, ',', ' ') ?> €</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Modal de modification d'une vente -->
<div id="edit-sale-modal" class="modal-overlay hidden">
    <div class="modal-card edit-sale-modal-card">
        <div class="modal-header">
            <h3 id="edit-sale-modal-title"><i class="fa-solid fa-pen-to-square"></i> Modifier la vente <span id="edit-sale-number">#0000</span></h3>
            <button type="button" class="modal-close" onclick="closeEditSaleModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="edit-sale-alert" class="pos-alert alert-danger hidden"></div>

            <!-- 1. Moyen de paiement -->
            <div class="edit-section">
                <label class="edit-section-label"><i class="fa-solid fa-wallet"></i> Moyen de paiement</label>
                <div class="edit-payment-options">
                    <label class="edit-payment-opt cb">
                        <input type="radio" name="edit_payment_method" value="CB" id="edit-pay-cb">
                        <div class="opt-box">
                            <i class="fa-solid fa-credit-card"></i>
                            <span>CB</span>
                        </div>
                    </label>
                    <label class="edit-payment-opt especes">
                        <input type="radio" name="edit_payment_method" value="Especes" id="edit-pay-especes">
                        <div class="opt-box">
                            <i class="fa-solid fa-coins"></i>
                            <span>Espèces</span>
                        </div>
                    </label>
                    <label class="edit-payment-opt mixte">
                        <input type="radio" name="edit_payment_method" value="Mixte" id="edit-pay-mixte">
                        <div class="opt-box">
                            <i class="fa-solid fa-money-bill-transfer"></i>
                            <span>Mixte</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 2. Articles de la vente -->
            <div class="edit-section">
                <label class="edit-section-label"><i class="fa-solid fa-basket-shopping"></i> Articles de la vente</label>
                
                <!-- Liste dynamique des articles -->
                <div class="edit-sale-items-container" id="edit-sale-items-list">
                    <!-- Généré dynamiquement -->
                </div>

                <!-- Ajouter un article manquant -->
                <div class="edit-add-item-bar">
                    <select id="edit-add-product-select" class="form-control edit-select-product">
                        <option value="">-- Ajouter un article manquant... --</option>
                    </select>
                    <button type="button" class="btn-add-missing-item" onclick="addMissingItemToSale()">
                        <i class="fa-solid fa-plus"></i> Ajouter
                    </button>
                </div>
            </div>

            <!-- 3. Total recalculé -->
            <div class="edit-sale-total-bar">
                <span>Nouveau total de la vente :</span>
                <span class="edit-total-amount" id="edit-sale-total-display">0,00 €</span>
            </div>

            <!-- Actions -->
            <div class="modal-actions" style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--pos-border); padding-top: 15px; margin-top: 15px;">
                <button type="button" class="btn btn-secondary" onclick="closeEditSaleModal()" style="padding: 9px 18px; border-radius: 8px; cursor: pointer; border: 1px solid var(--pos-border); background: transparent; color: var(--pos-text-muted);">Annuler</button>
                <button type="button" class="btn btn-primary" id="btn-save-sale-edit" onclick="submitSaleUpdate()" style="padding: 9px 20px; border-radius: 8px; cursor: pointer; border: none; background: var(--pos-checkout); color: white; font-weight: 700; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-check"></i> <span class="btn-text">Enregistrer les modifications</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Notification Toast -->
<div id="pos-toast" class="pos-toast">
    <i class="fa-solid fa-circle-check"></i>
    <span id="toast-msg">Vente enregistrée !</span>
</div>

<script>
window.csrfToken = "<?= $_SESSION['csrf_token'] ?? '' ?>";
window.allProducts = <?= json_encode($allProducts ?? $products ?? []) ?>;
window.initialSales = <?= json_encode($recentSales ?? []) ?>;
</script>
<script src="js/pos.js?v=<?= file_exists(__DIR__ . '/../../js/pos.js') ? filemtime(__DIR__ . '/../../js/pos.js') : time() ?>"></script>
