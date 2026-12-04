// Formatter de monnaie (si besoin)
const formatMoney = (amount) => {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(amount);
};

// Afficher une notification
function showToast(message, isError = false) {
    const toast = document.getElementById('pos-toast');
    const msgEl = document.getElementById('toast-msg');
    const icon = toast.querySelector('i');
    
    msgEl.textContent = message;
    
    if (isError) {
        toast.style.borderColor = 'var(--pos-danger)';
        icon.className = 'fa-solid fa-circle-exclamation';
        icon.style.color = 'var(--pos-danger)';
    } else {
        toast.style.borderColor = 'var(--pos-primary)';
        icon.className = 'fa-solid fa-circle-check';
        icon.style.color = 'var(--pos-primary)';
    }

    toast.classList.add('show');
    
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

// Variables globales de filtrage
let activeCategory = 'all';

// Filtrer par catégorie
function filterCategory(category) {
    activeCategory = category;
    
    // Mettre à jour l'état actif des boutons
    const tabs = document.querySelectorAll('.category-tabs .tab-btn');
    tabs.forEach(tab => {
        if (tab.getAttribute('data-category') === category) {
            tab.classList.add('active');
        } else {
            tab.classList.remove('active');
        }
    });

    applyFilters();
}

// Filtrer par barre de recherche
function filterProductsByQuery() {
    applyFilters();
}

// Appliquer tous les filtres combinés (catégorie + recherche)
function applyFilters() {
    const query = document.getElementById('stock-search-input').value.toLowerCase().trim();
    const cards = document.querySelectorAll('#stock-grid .stock-card-item');

    cards.forEach(card => {
        const name = card.getAttribute('data-name') || '';
        const category = card.getAttribute('data-category') || '';
        
        const matchesCategory = (activeCategory === 'all' || category === activeCategory.toLowerCase());
        const matchesQuery = (name.includes(query) || category.includes(query));

        if (matchesCategory && matchesQuery) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

// Ajuster le stock par incrément/décrément (+/-)
function adjustStock(productId, delta) {
    const input = document.getElementById(`qty-input-${productId}`);
    if (input) {
        let val = parseInt(input.value) || 0;
        val += delta;
        if (val < 0) val = 0;
        input.value = val;
        checkProductChanges(productId);
        updateModifiedUI();
        recalculateKPIs();
    }
}

// Détection de modification lors de la frappe au clavier
function onStockInputChange(productId) {
    const input = document.getElementById(`qty-input-${productId}`);
    if (input) {
        let val = parseInt(input.value);
        if (isNaN(val) || val < 0) {
            // Laisser l'utilisateur taper si le champ est vide temporairement
            if (val < 0) input.value = 0;
        }
        checkProductChanges(productId);
        updateModifiedUI();
        recalculateKPIs();
    }
}

// Valider la saisie manuelle pour empêcher le négatif
function validateQtyInput(el, productId) {
    let val = parseInt(el.value);
    if (isNaN(val) || val < 0) val = 0;
    el.value = val;

    const pId = productId || el.getAttribute('data-product-id');
    if (pId) {
        checkProductChanges(pId);
        updateModifiedUI();
        recalculateKPIs();
    }
}

// Vérifier si un produit spécifique a été modifié par rapport à son stock enregistré
function checkProductChanges(productId) {
    const cardEl = document.getElementById(`stock-card-${productId}`);
    const input = document.getElementById(`qty-input-${productId}`);
    if (!cardEl || !input) return;

    const originalStock = parseInt(cardEl.getAttribute('data-original-stock')) || 0;
    const currentStock = parseInt(input.value) || 0;
    const isModified = (currentStock !== originalStock);

    const modifiedTag = document.getElementById(`modified-tag-${productId}`);
    if (isModified) {
        cardEl.classList.add('has-changes');
        if (modifiedTag) modifiedTag.style.display = 'inline-flex';
    } else {
        cardEl.classList.remove('has-changes');
        if (modifiedTag) modifiedTag.style.display = 'none';
    }

    // Mettre à jour l'apparence visuelle temporaire de la carte (classe & badge)
    const isOut = currentStock <= 0;
    const isLow = !isOut && currentStock < 10;
    cardEl.classList.toggle('card-out', isOut);
    cardEl.classList.toggle('card-low', isLow);
    cardEl.classList.toggle('card-ok', !isOut && !isLow);

    const badge = document.getElementById(`stock-badge-${productId}`);
    if (badge) {
        badge.className = 'stock-status-badge ' + (isOut ? 'status-out' : (isLow ? 'status-low' : 'status-ok'));
        badge.textContent = isOut ? 'Rupture' : (isLow ? 'Stock Bas' : 'En stock');
    }
}

// Mettre à jour l'état du bouton global et de la barre flottante
function updateModifiedUI() {
    const modifiedCards = document.querySelectorAll('#stock-grid .stock-card-item.has-changes');
    const count = modifiedCards.length;

    // Bouton de la barre d'outils
    const saveAllBtn = document.getElementById('save-all-stocks-btn');
    const saveAllBadge = document.getElementById('save-all-badge');
    if (saveAllBtn && saveAllBadge) {
        if (count > 0) {
            saveAllBtn.disabled = false;
            saveAllBadge.textContent = count;
            saveAllBadge.style.display = 'inline-flex';
            saveAllBtn.classList.add('active-changes');
        } else {
            saveAllBtn.disabled = true;
            saveAllBadge.style.display = 'none';
            saveAllBtn.classList.remove('active-changes');
        }
    }

    // Barre flottante en bas d'écran
    const floatingBar = document.getElementById('stock-floating-bar');
    const floatingCount = document.getElementById('floating-changes-count');
    if (floatingBar && floatingCount) {
        floatingCount.textContent = count;
        if (count > 0) {
            floatingBar.classList.remove('hidden');
        } else {
            floatingBar.classList.add('hidden');
        }
    }
}

// Enregistrer les modifications de stock d'un seul produit en BDD
async function saveStockLevel(productId) {
    const input = document.getElementById(`qty-input-${productId}`);
    if (!input) return;

    const newStock = parseInt(input.value);
    if (isNaN(newStock) || newStock < 0) {
        showToast('Le stock ne peut pas être négatif.', true);
        return;
    }

    const cardEl = document.getElementById(`stock-card-${productId}`);
    const saveBtn = cardEl.querySelector('.stock-save-btn');
    const originalHtml = saveBtn.innerHTML;

    // État de chargement
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Envoi...';

    try {
        const response = await fetch('index.php?route=api-pos-update-stock', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.csrfToken || ''
            },
            body: JSON.stringify({
                product_id: productId,
                stock: newStock
            })
        });

        const data = await response.json();

        if (data.success) {
            showToast('Stock mis à jour avec succès !');

            // Mettre à jour l'affichage et l'attribut d'origine
            const display = document.getElementById(`stock-display-${productId}`);
            if (display) display.textContent = newStock;
            cardEl.setAttribute('data-original-stock', newStock);

            // Réévaluer l'état de modification
            checkProductChanges(productId);
            updateModifiedUI();
            recalculateKPIs();

        } else {
            showToast(data.message || 'Erreur lors de la mise à jour.', true);
        }
    } catch (err) {
        showToast('Erreur de connexion au serveur.', true);
        console.error(err);
    } finally {
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalHtml;
    }
}

// Sauvegarder toutes les modifications en une seule fois (Batch Update)
async function saveAllStockLevels() {
    const modifiedCards = document.querySelectorAll('#stock-grid .stock-card-item.has-changes');
    if (modifiedCards.length === 0) {
        showToast('Aucun changement à sauvegarder.', false);
        return;
    }

    const items = [];
    modifiedCards.forEach(card => {
        const id = parseInt(card.getAttribute('data-id') || card.id.replace('stock-card-', ''));
        const input = document.getElementById(`qty-input-${id}`);
        if (id && input) {
            const stock = parseInt(input.value);
            items.push({ id, stock: isNaN(stock) ? 0 : stock });
        }
    });

    if (items.length === 0) return;

    const saveAllBtn = document.getElementById('save-all-stocks-btn');
    const floatingSaveBtn = document.getElementById('btn-floating-save');
    const originalToolbarHtml = saveAllBtn ? saveAllBtn.innerHTML : '';
    const originalFloatingHtml = floatingSaveBtn ? floatingSaveBtn.innerHTML : '';

    if (saveAllBtn) {
        saveAllBtn.disabled = true;
        saveAllBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Enregistrement...';
    }
    if (floatingSaveBtn) {
        floatingSaveBtn.disabled = true;
        floatingSaveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Enregistrement...';
    }

    try {
        const response = await fetch('index.php?route=api-pos-batch-update-stock', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.csrfToken || ''
            },
            body: JSON.stringify({ items })
        });

        const data = await response.json();

        if (data.success) {
            showToast(data.message || `${items.length} stocks mis à jour avec succès !`);

            // Mettre à jour chaque produit enregistré
            items.forEach(item => {
                const cardEl = document.getElementById(`stock-card-${item.id}`);
                const display = document.getElementById(`stock-display-${item.id}`);
                if (cardEl) {
                    cardEl.setAttribute('data-original-stock', item.stock);
                    if (display) display.textContent = item.stock;
                    checkProductChanges(item.id);
                }
            });

            updateModifiedUI();
            recalculateKPIs();
        } else {
            showToast(data.message || 'Erreur lors de la sauvegarde globale.', true);
        }
    } catch (err) {
        showToast('Erreur de connexion au serveur.', true);
        console.error(err);
    } finally {
        if (saveAllBtn) {
            saveAllBtn.disabled = false;
            saveAllBtn.innerHTML = originalToolbarHtml;
        }
        if (floatingSaveBtn) {
            floatingSaveBtn.disabled = false;
            floatingSaveBtn.innerHTML = originalFloatingHtml;
        }
        updateModifiedUI();
    }
}

// Annuler toutes les modifications non enregistrées
async function resetAllChanges() {
    const modifiedCards = document.querySelectorAll('#stock-grid .stock-card-item.has-changes');
    if (modifiedCards.length === 0) return;

    const confirmed = await confirmDialog({
        title: "Annuler les modifications ?",
        message: `Les ${modifiedCards.length} modification(s) de stock non enregistrée(s) seront perdues.`,
        confirmLabel: "Annuler les modifications",
        cancelLabel: "Continuer l'édition"
    });
    if (!confirmed) {
        return;
    }

    modifiedCards.forEach(card => {
        const id = parseInt(card.getAttribute('data-id') || card.id.replace('stock-card-', ''));
        const originalStock = parseInt(card.getAttribute('data-original-stock')) || 0;
        const input = document.getElementById(`qty-input-${id}`);
        if (input) {
            input.value = originalStock;
        }
        checkProductChanges(id);
    });

    updateModifiedUI();
    recalculateKPIs();
    showToast('Toutes les modifications ont été réinitialisées.');
}

// Recalculer les indicateurs statistiques (ruptures, stocks bas)
function recalculateKPIs() {
    const cards = document.querySelectorAll('#stock-grid .stock-card-item');
    let outCount = 0;
    let lowCount = 0;

    cards.forEach(card => {
        const qtyEl = card.querySelector('.stock-qty-input');
        if (qtyEl) {
            const stock = parseInt(qtyEl.value) || 0;
            if (stock <= 0) {
                outCount++;
            } else if (stock < 10) {
                lowCount++;
            }
        }
    });

    const ruptureVal = document.getElementById('rupture-stat-val');
    if (ruptureVal) ruptureVal.textContent = outCount;

    const lowVal = document.getElementById('low-stat-val');
    if (lowVal) lowVal.textContent = lowCount;

    const totalVal = document.getElementById('total-stat-val');
    if (totalVal) totalVal.textContent = cards.length;
}

/* =========================================================================
   GESTION DES PRODUITS (AJOUT / SUPPRESSION - ADMIN)
   ========================================================================= */

// Ouvrir le modal d'ajout
function openAddProductModal() {
    const modal = document.getElementById('product-modal');
    if (modal) {
        modal.classList.remove('hidden');
        document.getElementById('product-alert').classList.add('hidden');
        document.getElementById('product-form').reset();
    }
}

// Fermer le modal d'ajout
function closeAddProductModal() {
    const modal = document.getElementById('product-modal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

// Soumission du formulaire d'ajout
async function submitProductForm(e) {
    e.preventDefault();
    
    const form = document.getElementById('product-form');
    const alertEl = document.getElementById('product-alert');
    const submitBtn = document.getElementById('prod-submit-btn');
    const originalText = submitBtn.textContent;
    
    const formData = {
        name: document.getElementById('prod_name').value.trim(),
        category: document.getElementById('prod_category').value.trim(),
        price: parseFloat(document.getElementById('prod_price').value),
        stock: parseInt(document.getElementById('prod_stock').value) || 0
    };
    
    alertEl.classList.add('hidden');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Création...';
    
    try {
        const response = await fetch('index.php?route=api-pos-create-product', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.csrfToken || ''
            },
            body: JSON.stringify(formData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Produit créé avec succès !');
            closeAddProductModal();
            
            // Ajouter dynamiquement à la grille
            const grid = document.getElementById('stock-grid');
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = createCardHtml(data.product);
            const cardNode = tempDiv.firstElementChild;
            grid.appendChild(cardNode);
            
            // Ajouter dynamiquement à la liste des catégories si nouvelle
            addNewCategoryTabIfNeeded(data.product.category);
            
            // Recalculer les indicateurs statistiques
            recalculateKPIs();
        } else {
            alertEl.textContent = data.message || 'Erreur lors de la création.';
            alertEl.classList.remove('hidden');
        }
    } catch (err) {
        alertEl.textContent = 'Erreur réseau lors de la création.';
        alertEl.classList.remove('hidden');
        console.error(err);
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }
}

// Supprimer un produit
async function deleteProduct(productId, name) {
    const confirmed = await confirmDialog({
        title: "Supprimer le produit ?",
        message: `Le produit « ${name} » sera supprimé définitivement.`,
        confirmLabel: "Supprimer le produit",
        danger: true
    });
    if (!confirmed) {
        return;
    }
    
    try {
        const response = await fetch('index.php?route=api-pos-delete-product', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.csrfToken || ''
            },
            body: JSON.stringify({
                product_id: productId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Produit supprimé avec succès !');
            
            // Retirer de la grille
            const cardEl = document.getElementById(`stock-card-${productId}`);
            if (cardEl) {
                cardEl.remove();
            }
            
            // Recalculer les indicateurs statistiques et la barre de modifications
            updateModifiedUI();
            recalculateKPIs();
        } else {
            showToast(data.message || 'Erreur lors de la suppression.', true);
        }
    } catch (err) {
        showToast('Erreur de connexion au serveur.', true);
        console.error(err);
    }
}

// Générer l'HTML de la carte produit
function createCardHtml(product) {
    const isOut = product.stock <= 0;
    const isLow = !isOut && product.stock < 10;
    const cardStatusClass = isOut ? 'card-out' : (isLow ? 'card-low' : 'card-ok');
    const badgeStatusClass = isOut ? 'status-out' : (isLow ? 'status-low' : 'status-ok');
    const statusLabel = isOut ? 'Rupture' : (isLow ? 'Stock Bas' : 'En stock');
    const formattedPrice = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(product.price);

    const deleteButtonHtml = IS_ADMIN ? `
        <button class="delete-product-btn" onclick="deleteProduct(${product.id}, '${escapeHtml(product.name)}')" title="Supprimer ce produit">
            <i class="fa-solid fa-trash-can"></i>
        </button>
    ` : '';

    return `
        <div class="stock-card-item ${cardStatusClass}" 
             id="stock-card-${product.id}"
             data-id="${product.id}"
             data-original-stock="${product.stock}"
             data-name="${escapeHtml(product.name.toLowerCase())}"
             data-category="${escapeHtml(product.category.toLowerCase())}">
            
            <div class="stock-card-header">
                <span class="stock-card-category">${escapeHtml(product.category)}</span>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span class="stock-card-price">${formattedPrice} €</span>
                    ${deleteButtonHtml}
                </div>
            </div>

            <h3 class="stock-card-title">${escapeHtml(product.name)}</h3>

            <div class="stock-card-status">
                <span class="stock-status-badge ${badgeStatusClass}" id="stock-badge-${product.id}">
                    ${statusLabel}
                </span>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span class="stock-modified-tag" id="modified-tag-${product.id}" style="display: none;">
                        <i class="fa-solid fa-pen"></i> Modifié
                    </span>
                    <div class="stock-current-qty">
                        Stock : <strong id="stock-display-${product.id}">${product.stock}</strong>
                    </div>
                </div>
            </div>

            <div class="stock-card-actions">
                <div class="stock-qty-adjust">
                    <button class="adjust-btn minus-ten" onclick="adjustStock(${product.id}, -10)" title="Enlever 10">-10</button>
                    <button class="adjust-btn minus-one" onclick="adjustStock(${product.id}, -1)" title="Enlever 1">-1</button>
                    <input type="number" class="stock-qty-input" id="qty-input-${product.id}" data-product-id="${product.id}" value="${product.stock}" min="0" oninput="onStockInputChange(${product.id})" onchange="validateQtyInput(this, ${product.id})">
                    <button class="adjust-btn plus-one" onclick="adjustStock(${product.id}, 1)" title="Ajouter 1">+1</button>
                    <button class="adjust-btn plus-ten" onclick="adjustStock(${product.id}, 10)" title="Ajouter 10">+10</button>
                </div>
                <button class="stock-save-btn" onclick="saveStockLevel(${product.id})" title="Valider le stock">
                    <i class="fa-solid fa-floppy-disk"></i> Enregistrer
                </button>
            </div>
        </div>
    `;
}

// Utilitaires de sécurité
function escapeHtml(string) {
    return String(string).replace(/[&<>"']/g, function (s) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        }[s];
    });
}

// Ajouter dynamiquement un onglet de catégorie si non existant
function addNewCategoryTabIfNeeded(category) {
    const container = document.getElementById('category-tabs-container');
    if (!container) return;
    
    // Rechercher si l'onglet existe déjà
    const normalizedCategory = category.trim().toLowerCase();
    const existingTab = Array.from(container.querySelectorAll('.tab-btn')).find(tab => {
        return tab.getAttribute('data-category').toLowerCase() === normalizedCategory;
    });
    
    if (!existingTab) {
        const btn = document.createElement('button');
        btn.className = 'tab-btn';
        btn.setAttribute('data-category', category);
        btn.setAttribute('onclick', `filterCategory('${category.replace(/'/g, "\\'")}')`);
        btn.textContent = category;
        container.appendChild(btn);
    }
}

// Avertir si l'utilisateur quitte la page avec des modifications non enregistrées
window.addEventListener('beforeunload', (e) => {
    const modifiedCount = document.querySelectorAll('#stock-grid .stock-card-item.has-changes').length;
    if (modifiedCount > 0) {
        e.preventDefault();
        e.returnValue = '';
    }
});

