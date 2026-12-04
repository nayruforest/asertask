<?php
// Vue pour la gestion dédiée des stocks (POS Stock)
// Variables disponibles: $products, $productsByCategory, $categories

$isAdmin = Src\Controllers\AuthController::isLoggedIn() && $_SESSION['user_role_id'] <= 1;
?>
<link rel="stylesheet" href="css/pos.css?v=<?= file_exists(__DIR__ . '/../../css/pos.css') ? filemtime(__DIR__ . '/../../css/pos.css') : time() ?>">
<style>
/* Adapter le conteneur principal */
.main-content {
    max-width: 100% !important;
    padding: 20px !important;
}
.app-footer {
    display: none !important;
}
</style>

<div class="pos-stock-layout">
    <!-- En-tête -->
    <header class="pos-header">
        <div class="pos-title-area">
            <a href="index.php?route=pos" class="back-btn" title="Retour à la caisse"><i class="fa-solid fa-arrow-left"></i></a>
            <img src="css/images.png?v=<?= file_exists(__DIR__ . '/../../css/images.png') ? filemtime(__DIR__ . '/../../css/images.png') : time() ?>" alt="Logo ASER" class="pos-brand-logo">
            <h1>Gestion des Stocks <span>ASER</span></h1>
        </div>
        <div class="pos-stats">
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--pos-card);"><i class="fa-solid fa-boxes-stacked"></i></div>
                <div class="stat-info">
                    <span class="stat-label">Total Produits</span>
                    <span class="stat-value" id="total-stat-val"><?= count($products) ?></span>
                </div>
            </div>
            <?php
            $lowStockCount = 0;
            $outOfStockCount = 0;
            foreach ($products as $p) {
                if ($p['stock'] <= 0) $outOfStockCount++;
                elseif ($p['stock'] < 10) $lowStockCount++;
            }
            ?>
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--pos-danger);"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <div class="stat-info">
                    <span class="stat-label">En Rupture</span>
                    <span class="stat-value" id="rupture-stat-val"><?= $outOfStockCount ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--pos-warning);"><i class="fa-solid fa-circle-exclamation"></i></div>
                <div class="stat-info">
                    <span class="stat-label">Stocks Bas</span>
                    <span class="stat-value" id="low-stat-val"><?= $lowStockCount ?></span>
                </div>
            </div>
        </div>
    </header>

    <!-- Section Principale: Filtres & Grille -->
    <main class="pos-stock-main">
        <div class="stock-toolbar">
            <!-- Onglets de Catégories -->
            <div class="category-tabs" id="category-tabs-container">
                <button class="tab-btn active" data-category="all" onclick="filterCategory('all')">Tous</button>
                <?php foreach ($categories as $cat): ?>
                    <button class="tab-btn" data-category="<?= htmlspecialchars($cat) ?>" onclick="filterCategory('<?= htmlspecialchars(addslashes($cat)) ?>')"><?= htmlspecialchars($cat) ?></button>
                <?php endforeach; ?>
            </div>

            <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <!-- Barre de Recherche -->
                <div class="stock-search-bar" style="margin-bottom: 0; min-width: 300px;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="stock-search-input" placeholder="Rechercher un produit..." onkeyup="filterProductsByQuery()">
                </div>
                <!-- Bouton Tout Enregistrer -->
                <button id="save-all-stocks-btn" class="save-all-stocks-btn" onclick="saveAllStockLevels()" disabled title="Enregistrer tous les changements de stock">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Enregistrer tout</span>
                    <span id="save-all-badge" class="save-all-badge" style="display: none;">0</span>
                </button>
                <?php if ($isAdmin): ?>
                    <button class="add-product-btn" onclick="openAddProductModal()">
                        <i class="fa-solid fa-plus"></i> Ajouter un Produit
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Grille de Gestion des Stocks -->
        <section class="stock-grid" id="stock-grid">
            <?php foreach ($products as $p): ?>
                <?php 
                $isOut = $p['stock'] <= 0;
                $isLow = !$isOut && $p['stock'] < 10;
                $cardStatusClass = $isOut ? 'card-out' : ($isLow ? 'card-low' : 'card-ok');
                $badgeStatusClass = $isOut ? 'status-out' : ($isLow ? 'status-low' : 'status-ok');
                $statusLabel = $isOut ? 'Rupture' : ($isLow ? 'Stock Bas' : 'En stock');
                ?>
                <div class="stock-card-item <?= $cardStatusClass ?>" 
                     id="stock-card-<?= $p['id'] ?>"
                     data-id="<?= $p['id'] ?>"
                     data-original-stock="<?= $p['stock'] ?>"
                     data-name="<?= htmlspecialchars(strtolower($p['name'])) ?>"
                     data-category="<?= htmlspecialchars(strtolower($p['category'])) ?>">
                    
                    <div class="stock-card-header">
                        <span class="stock-card-category"><?= htmlspecialchars($p['category']) ?></span>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span class="stock-card-price"><?= number_format($p['price'], 2, ',', ' ') ?> €</span>
                            <?php if ($isAdmin): ?>
                                <button class="delete-product-btn" onclick="deleteProduct(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['name'])) ?>')" title="Supprimer ce produit">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <h3 class="stock-card-title"><?= htmlspecialchars($p['name']) ?></h3>

                    <div class="stock-card-status">
                        <span class="stock-status-badge <?= $badgeStatusClass ?>" id="stock-badge-<?= $p['id'] ?>">
                            <?= $statusLabel ?>
                        </span>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span class="stock-modified-tag" id="modified-tag-<?= $p['id'] ?>" style="display: none;">
                                <i class="fa-solid fa-pen"></i> Modifié
                            </span>
                            <div class="stock-current-qty">
                                Stock : <strong id="stock-display-<?= $p['id'] ?>"><?= $p['stock'] ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="stock-card-actions">
                        <div class="stock-qty-adjust">
                            <button class="adjust-btn minus-ten" onclick="adjustStock(<?= $p['id'] ?>, -10)" title="Enlever 10">-10</button>
                            <button class="adjust-btn minus-one" onclick="adjustStock(<?= $p['id'] ?>, -1)" title="Enlever 1">-1</button>
                            <input type="number" class="stock-qty-input" id="qty-input-<?= $p['id'] ?>" data-product-id="<?= $p['id'] ?>" value="<?= $p['stock'] ?>" min="0" oninput="onStockInputChange(<?= $p['id'] ?>)" onchange="validateQtyInput(this, <?= $p['id'] ?>)">
                            <button class="adjust-btn plus-one" onclick="adjustStock(<?= $p['id'] ?>, 1)" title="Ajouter 1">+1</button>
                            <button class="adjust-btn plus-ten" onclick="adjustStock(<?= $p['id'] ?>, 10)" title="Ajouter 10">+10</button>
                        </div>
                        <button class="stock-save-btn" onclick="saveStockLevel(<?= $p['id'] ?>)" title="Valider le stock">
                            <i class="fa-solid fa-floppy-disk"></i> Enregistrer
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    </main>
</div>

<!-- Barre flottante pour enregistrer toutes les modifications -->
<div id="stock-floating-bar" class="stock-floating-bar hidden">
    <div class="floating-bar-content">
        <div class="floating-bar-info">
            <div class="floating-icon-pulse"><i class="fa-solid fa-boxes-stacked"></i></div>
            <span><strong id="floating-changes-count">0</strong> modification(s) en attente</span>
        </div>
        <div class="floating-bar-actions">
            <button type="button" class="btn-floating-cancel" onclick="resetAllChanges()" title="Annuler toutes les modifications non enregistrées">
                <i class="fa-solid fa-rotate-left"></i> Annuler
            </button>
            <button type="button" class="btn-floating-save" id="btn-floating-save" onclick="saveAllStockLevels()" title="Enregistrer toutes les modifications">
                <i class="fa-solid fa-floppy-disk"></i> Enregistrer tout
            </button>
        </div>
    </div>
</div>


<!-- Modal d'ajout de produit (Admin) -->
<?php if ($isAdmin): ?>
<div id="product-modal" class="modal-overlay hidden">
    <div class="modal-card" style="max-width: 500px; width: 95%;">
        <div class="modal-header">
            <h3><i class="fa-solid fa-cart-plus"></i> Ajouter un produit</h3>
            <button class="modal-close" onclick="closeAddProductModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="product-alert" class="pos-alert alert-danger hidden"></div>
            
            <form id="product-form" onsubmit="submitProductForm(event)">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="prod_name" style="display: block; margin-bottom: 5px; font-weight: 600;">Nom du produit *</label>
                    <input type="text" id="prod_name" name="name" required placeholder="Ex: Orangina" class="form-control" style="width: 100%; box-sizing: border-box;">
                </div>

                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="prod_category" style="display: block; margin-bottom: 5px; font-weight: 600;">Catégorie *</label>
                    <input type="text" id="prod_category" name="category" list="categories-list" required placeholder="Ex: Boissons" class="form-control" style="width: 100%; box-sizing: border-box;">
                    <datalist id="categories-list">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div style="display: flex; gap: 15px; margin-bottom: 20px;">
                    <div class="form-group" style="flex: 1;">
                        <label for="prod_price" style="display: block; margin-bottom: 5px; font-weight: 600;">Prix unitaire (€) *</label>
                        <input type="number" id="prod_price" name="price" step="0.01" min="0" required placeholder="Ex: 1.50" class="form-control" style="width: 100%; box-sizing: border-box;">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label for="prod_stock" style="display: block; margin-bottom: 5px; font-weight: 600;">Stock initial *</label>
                        <input type="number" id="prod_stock" name="stock" min="0" required placeholder="Ex: 50" value="0" class="form-control" style="width: 100%; box-sizing: border-box;">
                    </div>
                </div>

                <div class="modal-actions" style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--pos-border); padding-top: 15px;">
                    <button type="button" class="btn btn-secondary" onclick="closeAddProductModal()" style="padding: 8px 16px; border-radius: 6px; cursor: pointer; border: 1px solid var(--pos-border); background: transparent; color: var(--pos-text-muted);">Annuler</button>
                    <button type="submit" class="btn btn-primary" id="prod-submit-btn" style="padding: 8px 16px; border-radius: 6px; cursor: pointer; border: none; background: var(--pos-primary); color: white; font-weight: bold;">Créer le produit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Notification Toast -->
<div id="pos-toast" class="pos-toast">
    <i class="fa-solid fa-circle-check"></i>
    <span id="toast-msg">Stock mis à jour !</span>
</div>

<script>
// Injection des permissions côté client
const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
window.csrfToken = "<?= $_SESSION['csrf_token'] ?? '' ?>";
</script>
<script src="js/pos_stock.js?v=<?= file_exists(__DIR__ . '/../../js/pos_stock.js') ? filemtime(__DIR__ . '/../../js/pos_stock.js') : time() ?>"></script>
