<?php
// Vue pour la gestion dédiée des stocks (POS Stock)
// Variables disponibles: $products, $productsByCategory, $categories

$isAdmin = Src\Controllers\AuthController::isLoggedIn() && $_SESSION['user_role_id'] <= 1;
$outOfStockCount = count(array_filter($products, fn($p) => $p['stock'] <= 0));
$lowStockCount = count(array_filter($products, fn($p) => $p['stock'] > 0 && $p['stock'] < 10));
?>
<link rel="stylesheet" href="css/pos.css?v=<?= filemtime(__DIR__ . '/../../css/pos.css') ?>">

<div class="pos-stock-layout">
    <header class="pos-header">
        <h1>Stocks</h1>
        <div class="stat-card">Produits<span class="stat-value" id="total-stat-val"><?= count($products) ?></span></div>
        <div class="stat-card">Stock bas<span class="stat-value" id="low-stat-val"><?= $lowStockCount ?></span></div>
        <div class="stat-card">En rupture<span class="stat-value" id="rupture-stat-val"><?= $outOfStockCount ?></span></div>
    </header>

    <div class="stock-toolbar">
        <div class="category-tabs" id="category-tabs-container">
            <button type="button" class="tab-btn active" data-category="all" onclick="filterCategory(this.dataset.category)">Tous</button>
            <?php foreach ($categories as $cat): ?>
                <button type="button" class="tab-btn" data-category="<?= htmlspecialchars($cat) ?>" onclick="filterCategory(this.dataset.category)"><?= htmlspecialchars($cat) ?></button>
            <?php endforeach; ?>
        </div>
        <input type="search" id="stock-search-input" class="form-control" placeholder="Rechercher un produit" aria-label="Rechercher un produit" oninput="applyFilters()">
        <?php if ($isAdmin): ?>
            <button type="button" class="btn btn-primary" onclick="openAddProductModal()">Ajouter un produit</button>
        <?php endif; ?>
    </div>

    <div id="stock-grid">
        <?php foreach ($products as $p): ?>
            <?php include __DIR__ . '/partials/stock_row.php'; ?>
        <?php endforeach; ?>
    </div>
    <p class="empty-state hidden" id="stock-empty">Aucun produit ne correspond.</p>
</div>

<!-- Modifications en attente -->
<div id="stock-floating-bar" class="stock-floating-bar hidden">
    <span id="floating-changes-count"></span>
    <button type="button" class="btn btn-secondary" onclick="resetAllChanges()">Annuler</button>
    <button type="button" class="btn btn-primary" id="btn-floating-save" onclick="saveAllStockLevels()">Tout enregistrer</button>
</div>

<!-- Ajout d'un produit (Admin) -->
<?php if ($isAdmin): ?>
<div id="product-modal" class="modal-overlay hidden">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Ajouter un produit</h3>
            <button type="button" class="modal-close" aria-label="Fermer" onclick="closeAddProductModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="product-alert" class="alert alert-danger hidden"></div>
            <form id="product-form" onsubmit="submitProductForm(event)">
                <div class="form-group">
                    <label for="prod_name">Nom du produit *</label>
                    <input type="text" id="prod_name" name="name" required placeholder="Ex : Orangina">
                </div>
                <div class="form-group">
                    <label for="prod_category">Catégorie *</label>
                    <input type="text" id="prod_category" name="category" list="categories-list" required placeholder="Ex : Boissons">
                    <datalist id="categories-list">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="prod_price">Prix unitaire (€) *</label>
                        <input type="number" id="prod_price" name="price" step="0.01" min="0" required placeholder="Ex : 1,50">
                    </div>
                    <div class="form-group">
                        <label for="prod_stock">Stock initial *</label>
                        <input type="number" id="prod_stock" name="stock" min="0" required value="0">
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeAddProductModal()">Annuler</button>
                    <button type="submit" class="btn btn-primary" id="prod-submit-btn">Créer le produit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// Injection des permissions côté client
const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
window.csrfToken = "<?= $_SESSION['csrf_token'] ?? '' ?>";
</script>
<script src="js/pos_stock.js?v=<?= filemtime(__DIR__ . '/../../js/pos_stock.js') ?>"></script>
