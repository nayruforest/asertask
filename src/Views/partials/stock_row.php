<?php
// Ligne de stock d'un produit. Variables attendues : $p, $isAdmin
// Même structure que createCardHtml() dans js/pos_stock.js.
$isOut = $p['stock'] <= 0;
$isLow = !$isOut && $p['stock'] < 10;
?>
<div class="stock-card-item" id="stock-card-<?= $p['id'] ?>" data-id="<?= $p['id'] ?>" data-original-stock="<?= $p['stock'] ?>"
     data-name="<?= htmlspecialchars(mb_strtolower($p['name'])) ?>" data-category="<?= htmlspecialchars(mb_strtolower($p['category'])) ?>">
    <div>
        <h3 class="stock-card-title"><?= htmlspecialchars($p['name']) ?></h3>
        <span class="stock-card-category"><?= htmlspecialchars($p['category']) ?></span>
    </div>
    <span class="stock-card-price"><?= number_format($p['price'], 2, ',', ' ') ?> €</span>
    <span><span class="stock-status-badge <?= $isOut ? 'status-out' : ($isLow ? 'status-low' : 'status-ok') ?>" id="stock-badge-<?= $p['id'] ?>"><?= $isOut ? 'Rupture' : ($isLow ? 'Stock bas' : 'En stock') ?></span></span>
    <div class="stock-qty-adjust">
        <button type="button" class="adjust-btn" onclick="adjustStock(<?= $p['id'] ?>, -10)" title="Enlever 10">−10</button>
        <button type="button" class="adjust-btn" onclick="adjustStock(<?= $p['id'] ?>, -1)" title="Enlever 1">−1</button>
        <input type="number" class="stock-qty-input" id="qty-input-<?= $p['id'] ?>" data-product-id="<?= $p['id'] ?>" value="<?= $p['stock'] ?>" min="0" aria-label="Stock de <?= htmlspecialchars($p['name']) ?>" oninput="onStockInputChange(<?= $p['id'] ?>)" onchange="validateQtyInput(this, <?= $p['id'] ?>)">
        <button type="button" class="adjust-btn" onclick="adjustStock(<?= $p['id'] ?>, 1)" title="Ajouter 1">+1</button>
        <button type="button" class="adjust-btn" onclick="adjustStock(<?= $p['id'] ?>, 10)" title="Ajouter 10">+10</button>
    </div>
    <button type="button" class="btn btn-primary stock-save-btn" onclick="saveStockLevel(<?= $p['id'] ?>)">Enregistrer</button>
    <?php if ($isAdmin): ?>
        <button type="button" class="btn-text-link is-danger" onclick="deleteProduct(<?= $p['id'] ?>, <?= htmlspecialchars(json_encode($p['name']), ENT_QUOTES) ?>)">Supprimer</button>
    <?php endif; ?>
</div>
