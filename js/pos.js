let cart = [];
let currentSales = window.initialSales || [];
let editingSale = null;

// Échappement HTML sécurisé
function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Formatter de monnaie
const formatMoney = (amount) => {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(parseFloat(amount) || 0);
};

// Ajouter un produit au panier
function addToCart(id, name, price, stock) {
    const existingItem = cart.find(item => item.id === id);
    const currentQty = existingItem ? existingItem.quantity : 0;
    
    if (currentQty + 1 > stock) {
        showToast(`Stock insuffisant pour ${name} (Max : ${stock})`, true);
        return;
    }

    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ id, name, price, quantity: 1 });
    }
    updateCartUI();
}

// Mettre à jour la quantité d'un item
function updateQuantity(id, delta) {
    const itemIndex = cart.findIndex(item => item.id === id);
    if (itemIndex > -1) {
        if (delta > 0) {
            const cardEl = document.getElementById(`prod-card-${id}`);
            if (cardEl) {
                const stock = parseInt(cardEl.getAttribute('data-stock') || '0');
                if (cart[itemIndex].quantity + delta > stock) {
                    showToast(`Stock insuffisant (Max : ${stock})`, true);
                    return;
                }
            }
        }
        cart[itemIndex].quantity += delta;
        if (cart[itemIndex].quantity <= 0) {
            cart.splice(itemIndex, 1);
        }
        updateCartUI();
    }
}

// Vider le panier
function clearCart() {
    cart = [];
    updateCartUI();
}

// Mettre à jour l'interface du panier
function updateCartUI() {
    const cartContainer = document.getElementById('cart-items');
    const totalDisplay = document.getElementById('cart-total-display');
    const btnPrice = document.getElementById('checkout-btn-price');
    const checkoutBtn = document.getElementById('checkout-btn');

    if (cart.length === 0) {
        cartContainer.innerHTML = `
            <div class="empty-cart">
                <i class="fa-solid fa-basket-shopping"></i>
                <p>Le panier est vide</p>
                <span>Sélectionnez des produits à gauche</span>
            </div>
        `;
        totalDisplay.textContent = '0,00 €';
        btnPrice.textContent = '0,00 €';
        checkoutBtn.disabled = true;
        return;
    }

    let total = 0;
    let html = '';

    cart.forEach(item => {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;
        html += `
            <div class="cart-item">
                <div class="cart-item-info">
                    <span class="cart-item-name">${escapeHtml(item.name)}</span>
                    <span class="cart-item-price">${formatMoney(itemTotal)}</span>
                </div>
                <div class="cart-item-controls">
                    <button class="qty-btn" onclick="updateQuantity(${item.id}, -1)"><i class="fa-solid fa-minus"></i></button>
                    <span class="item-qty">${item.quantity}</span>
                    <button class="qty-btn" onclick="updateQuantity(${item.id}, 1)"><i class="fa-solid fa-plus"></i></button>
                </div>
            </div>
        `;
    });

    cartContainer.innerHTML = html;
    
    const formattedTotal = formatMoney(total);
    totalDisplay.textContent = formattedTotal;
    btnPrice.textContent = formattedTotal;
    checkoutBtn.disabled = false;
    
    // Scroller vers le bas pour voir les nouveaux articles
    cartContainer.scrollTop = cartContainer.scrollHeight;
}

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

// Fonction pour mettre à jour la liste des ventes dans l'UI
function updateSalesList(sales) {
    currentSales = sales || [];
    const salesList = document.getElementById('sales-list');
    if (!sales || sales.length === 0) {
        salesList.innerHTML = '<p class="text-muted">Aucune vente enregistrée sur cette période.</p>';
        return;
    }
    
    let html = '';
    sales.forEach(sale => {
        const dateObj = new Date(sale.created_at);
        const timeStr = `${String(dateObj.getHours()).padStart(2, '0')}:${String(dateObj.getMinutes()).padStart(2, '0')} - ${String(dateObj.getDate()).padStart(2, '0')}/${String(dateObj.getMonth()+1).padStart(2, '0')}`;
        
        let itemsHtml = '';
        if (sale.items) {
            sale.items.forEach(item => {
                itemsHtml += `<li>${item.quantity}x ${escapeHtml(item.product_name)}</li>`;
            });
        }
        
        const methodClass = 'badge-' + sale.payment_method.toLowerCase();
        let icon = 'fa-money-bill-transfer';
        if (sale.payment_method === 'CB') icon = 'fa-credit-card';
        if (sale.payment_method === 'Especes') icon = 'fa-coins';

        html += `
            <div class="sale-item" id="sale-item-${sale.id}" style="animation: slideIn 0.3s ease">
                <div class="sale-header">
                    <div class="sale-header-info">
                        <span class="sale-id">#${String(sale.id).padStart(4, '0')}</span>
                        <span class="sale-time">${timeStr}</span>
                    </div>
                    <button type="button" class="btn-edit-sale" onclick="openEditSaleModal(${sale.id})" title="Modifier cette vente">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                </div>
                <div class="sale-body">
                    <ul class="sale-products">
                        ${itemsHtml}
                    </ul>
                    <div class="sale-summary">
                        <span class="sale-method ${methodClass}"><i class="fa-solid ${icon}"></i> ${sale.payment_method}</span>
                        <span class="sale-total">${formatMoney(sale.total_amount)}</span>
                    </div>
                </div>
            </div>
        `;
    });
    
    salesList.innerHTML = html;
}

// Filtrer l'historique des ventes selon la période et le type de paiement (sans rechargement de page)
async function filterSalesHistory(period = null, paymentMethod = null) {
    const periodSelect = document.getElementById('sales-period-select');
    const paymentSelect = document.getElementById('sales-payment-select');
    
    const activePeriod = period !== null ? period : (periodSelect?.value || 'all');
    const activePayment = paymentMethod !== null ? paymentMethod : (paymentSelect?.value || 'all');

    const salesList = document.getElementById('sales-list');
    if (!salesList) return;

    // Feedback visuel pendant le chargement
    salesList.style.opacity = '0.5';
    salesList.style.pointerEvents = 'none';

    try {
        const response = await fetch(`index.php?route=api-pos-data&period=${encodeURIComponent(activePeriod)}&payment_method=${encodeURIComponent(activePayment)}`);
        const data = await response.json();

        if (data.success && Array.isArray(data.sales)) {
            updateSalesList(data.sales);
        } else {
            salesList.innerHTML = '<p class="text-muted">Aucune vente enregistrée sur cette sélection.</p>';
        }
    } catch (err) {
        console.error('Erreur filtrage ventes:', err);
        showToast('Erreur lors du filtrage des ventes.', true);
    } finally {
        salesList.style.opacity = '1';
        salesList.style.pointerEvents = 'auto';
    }
}

// Fonction pour mettre à jour les statistiques
function updateStats(stats) {
    if (stats) {
        document.querySelector('#stat-today .stat-value').textContent = formatMoney(stats.today || 0);
        document.querySelector('#stat-month .stat-value').textContent = formatMoney(stats.month || 0);
    }
}

// Processer le paiement
async function processCheckout() {
    if (cart.length === 0) return;
    
    const checkoutBtn = document.getElementById('checkout-btn');
    checkoutBtn.disabled = true;
    const originalText = checkoutBtn.querySelector('.btn-text').textContent;
    checkoutBtn.querySelector('.btn-text').innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Traitement...';
    
    const totalAmount = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
    const activePeriod = document.getElementById('sales-period-select')?.value || 'all';
    const activePayment = document.getElementById('sales-payment-select')?.value || 'all';
    
    const payload = {
        items: cart,
        total_amount: totalAmount,
        payment_method: paymentMethod,
        period: activePeriod,
        payment_filter: activePayment
    };
    
    try {
        const response = await fetch('index.php?route=api-pos-checkout', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.csrfToken || ''
            },
            body: JSON.stringify(payload)
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Vente enregistrée avec succès !');
            
            // Décrémenter les stocks affichés sur les cartes produits et dans le tableau de gestion
            cart.forEach(item => {
                const cardEl = document.getElementById(`prod-card-${item.id}`);
                if (cardEl) {
                    const currentStock = parseInt(cardEl.getAttribute('data-stock') || '0');
                    const newStock = Math.max(0, currentStock - item.quantity);
                    cardEl.setAttribute('data-stock', newStock);
                    
                    // Mettre à jour les classes
                    cardEl.className = 'product-card ' + (newStock <= 0 ? 'out-of-stock' : (newStock < 10 ? 'low-stock' : ''));
                    
                    // Mettre à jour le badge de stock
                    const badgeContainer = cardEl.querySelector('.product-stock');
                    if (badgeContainer) {
                        if (newStock <= 0) {
                            badgeContainer.innerHTML = '<span class="stock-badge badge-out"><i class="fa-solid fa-triangle-exclamation"></i> Rupture</span>';
                        } else if (newStock < 10) {
                            badgeContainer.innerHTML = `<span class="stock-badge badge-low"><i class="fa-solid fa-circle-exclamation"></i> Restant : ${newStock}</span>`;
                        } else {
                            badgeContainer.innerHTML = `<span class="stock-badge badge-ok"><i class="fa-solid fa-circle-check"></i> En stock : ${newStock}</span>`;
                        }
                    }
                    
                    // Mettre à jour l'état du bouton add
                    const addBtn = cardEl.querySelector('.add-btn');
                    if (addBtn) {
                        if (newStock <= 0) {
                            addBtn.setAttribute('disabled', 'disabled');
                        } else {
                            addBtn.removeAttribute('disabled');
                        }
                    }
                }
                
                // Mettre à jour également le tableau de gestion des stocks
                const tableInput = document.getElementById(`stock-input-${item.id}`);
                if (tableInput) tableInput.value = Math.max(0, parseInt(tableInput.value) - item.quantity);
                
                const tableQtySpan = document.getElementById(`stock-qty-val-${item.id}`);
                if (tableQtySpan) {
                    const newStock = Math.max(0, parseInt(tableQtySpan.textContent) - item.quantity);
                    tableQtySpan.textContent = newStock;
                    
                    const tableStatusBadge = document.getElementById(`stock-status-badge-${item.id}`);
                    if (tableStatusBadge) {
                        tableStatusBadge.className = 'stock-status-badge ' + (newStock <= 0 ? 'status-out' : (newStock < 10 ? 'status-low' : 'status-ok'));
                        tableStatusBadge.textContent = newStock <= 0 ? 'Rupture' : (newStock < 10 ? 'Stock Bas' : 'OK');
                    }
                }
            });

            clearCart();
            
            // Mise à jour de l'UI avec les nouvelles données
            if (data.sales) updateSalesList(data.sales);
            if (data.stats) updateStats(data.stats);
        } else {
            showToast(data.message || 'Erreur lors de la vente.', true);
        }
    } catch (err) {
        showToast('Erreur de connexion au serveur.', true);
        console.error(err);
    } finally {
        checkoutBtn.querySelector('.btn-text').textContent = originalText;
        if (cart.length > 0) checkoutBtn.disabled = false;
    }
}

// ==============================================================================
// GESTION DE LA MODIFICATION D'UNE VENTE
// ==============================================================================

// Afficher un message d'alerte dans le modal d'édition
function showEditAlert(message) {
    const alert = document.getElementById('edit-sale-alert');
    if (alert) {
        alert.textContent = message;
        alert.classList.remove('hidden');
    }
}

// Masquer le message d'alerte dans le modal d'édition
function hideEditAlert() {
    const alert = document.getElementById('edit-sale-alert');
    if (alert) {
        alert.textContent = '';
        alert.classList.add('hidden');
    }
}

// Mettre à jour l'affichage des stocks sur les cartes produits du catalogue
function updateCatalogProductsStock(products) {
    if (!products || !Array.isArray(products)) return;
    
    products.forEach(p => {
        const cardEl = document.getElementById(`prod-card-${p.id}`);
        if (cardEl) {
            const newStock = parseInt(p.stock);
            cardEl.setAttribute('data-stock', newStock);
            cardEl.className = 'product-card ' + (newStock <= 0 ? 'out-of-stock' : (newStock < 10 ? 'low-stock' : ''));

            const badgeContainer = cardEl.querySelector('.product-stock');
            if (badgeContainer) {
                if (newStock <= 0) {
                    badgeContainer.innerHTML = '<span class="stock-badge badge-out"><i class="fa-solid fa-triangle-exclamation"></i> Rupture</span>';
                } else if (newStock < 10) {
                    badgeContainer.innerHTML = `<span class="stock-badge badge-low"><i class="fa-solid fa-circle-exclamation"></i> Restant : ${newStock}</span>`;
                } else {
                    badgeContainer.innerHTML = `<span class="stock-badge badge-ok"><i class="fa-solid fa-circle-check"></i> En stock : ${newStock}</span>`;
                }
            }

            const addBtn = cardEl.querySelector('.add-btn');
            if (addBtn) {
                if (newStock <= 0) {
                    addBtn.setAttribute('disabled', 'disabled');
                } else {
                    addBtn.removeAttribute('disabled');
                }
            }
        }
    });
}

// Remplir le menu déroulant des produits pour l'ajout d'article manquant
function populateEditProductSelect() {
    const select = document.getElementById('edit-add-product-select');
    if (!select) return;

    select.innerHTML = '<option value="">-- Ajouter un article manquant... --</option>';

    // Si window.allProducts est vide ou incomplet, récupérer depuis les cartes du catalogue dans le DOM en secours
    if (!window.allProducts || window.allProducts.length <= 1) {
        const domCards = document.querySelectorAll('.product-card[id^="prod-card-"]');
        if (domCards.length > 0) {
            const fallbackList = [];
            domCards.forEach(card => {
                const id = parseInt(card.id.replace('prod-card-', ''));
                const nameEl = card.querySelector('.product-name');
                const name = nameEl ? nameEl.textContent.trim() : '';
                const priceEl = card.querySelector('.product-price');
                const priceText = priceEl ? priceEl.textContent.replace(/[^0-9,.]/g, '').replace(',', '.') : '0';
                const stock = parseInt(card.getAttribute('data-stock') || '0');
                const blockEl = card.closest('.category-block');
                const catTitleEl = blockEl ? blockEl.querySelector('.category-title') : null;
                const cat = catTitleEl ? catTitleEl.textContent.trim() : 'Général';
                fallbackList.push({
                    id: id,
                    name: name,
                    price: parseFloat(priceText) || 0,
                    stock: stock,
                    category: cat
                });
            });
            if (fallbackList.length > (window.allProducts ? window.allProducts.length : 0)) {
                window.allProducts = fallbackList;
            }
        }
    }

    if (window.allProducts && window.allProducts.length > 0) {
        const categories = {};
        window.allProducts.forEach(prod => {
            const cat = prod.category || 'Autres';
            if (!categories[cat]) categories[cat] = [];
            categories[cat].push(prod);
        });

        // Trier les catégories par ordre alphabétique
        const sortedCats = Object.keys(categories).sort();

        sortedCats.forEach(catName => {
            const optgroup = document.createElement('optgroup');
            optgroup.label = catName;
            // Trier les produits par nom
            categories[catName].sort((a, b) => a.name.localeCompare(b.name)).forEach(prod => {
                const opt = document.createElement('option');
                opt.value = prod.id;
                opt.textContent = `${prod.name} (${formatMoney(prod.price)}) - Stock : ${prod.stock}`;
                optgroup.appendChild(opt);
            });
            select.appendChild(optgroup);
        });
    }
}

// Ouvrir le modal d'édition d'une vente
async function openEditSaleModal(saleId) {
    let sale = currentSales.find(s => parseInt(s.id) === parseInt(saleId));

    if (!sale || !sale.items) {
        try {
            const res = await fetch(`index.php?route=api-pos-sale-details&id=${saleId}`);
            const data = await res.json();
            if (data.success && data.sale) {
                sale = data.sale;
            } else {
                showToast(data.message || 'Impossible de charger les données de la vente.', true);
                return;
            }
        } catch (e) {
            showToast('Erreur lors du chargement de la vente.', true);
            return;
        }
    }

    // S'assurer que tous les produits du catalogue sont bien chargés
    if (!window.allProducts || window.allProducts.length <= 1) {
        try {
            const resData = await fetch('index.php?route=api-pos-data');
            const dataData = await resData.json();
            if (dataData.success && dataData.products && dataData.products.length > 0) {
                window.allProducts = dataData.products;
            }
        } catch (e) {
            console.error("Erreur actualisation allProducts:", e);
        }
    }

    // Mémoriser les quantités d'origine pour le calcul des limites de stock
    const origQuantities = {};
    (sale.items || []).forEach(item => {
        origQuantities[parseInt(item.product_id)] = parseInt(item.quantity);
    });

    // Structure de travail modifiable
    editingSale = {
        id: parseInt(sale.id),
        payment_method: sale.payment_method,
        originalQuantities: origQuantities,
        items: (sale.items || []).map(item => ({
            product_id: parseInt(item.product_id),
            product_name: item.product_name,
            quantity: parseInt(item.quantity),
            unit_price: parseFloat(item.unit_price)
        }))
    };

    document.getElementById('edit-sale-number').textContent = '#' + String(sale.id).padStart(4, '0');
    hideEditAlert();

    // Pré-sélectionner le moyen de paiement actuel
    const radio = document.querySelector(`input[name="edit_payment_method"][value="${sale.payment_method}"]`);
    if (radio) {
        radio.checked = true;
    }

    populateEditProductSelect();
    renderEditSaleItems();

    const modal = document.getElementById('edit-sale-modal');
    if (modal) {
        modal.classList.remove('hidden');
    }
}

// Fermer le modal d'édition
function closeEditSaleModal() {
    const modal = document.getElementById('edit-sale-modal');
    if (modal) {
        modal.classList.add('hidden');
    }
    editingSale = null;
    hideEditAlert();
}

// Rendre la liste des articles dans le modal d'édition
function renderEditSaleItems() {
    const container = document.getElementById('edit-sale-items-list');
    const totalDisplay = document.getElementById('edit-sale-total-display');
    if (!container || !editingSale) return;

    if (editingSale.items.length === 0) {
        container.innerHTML = `
            <div class="edit-empty-items">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <p>Aucun article dans cette vente. Veuillez ajouter au moins un produit ci-dessous.</p>
            </div>
        `;
        totalDisplay.textContent = '0,00 €';
        return;
    }

    let total = 0;
    let html = '';

    editingSale.items.forEach(item => {
        const subtotal = item.quantity * item.unit_price;
        total += subtotal;

        html += `
            <div class="edit-sale-item-row" data-product-id="${item.product_id}">
                <div class="edit-item-info">
                    <span class="edit-item-name">${escapeHtml(item.product_name)}</span>
                    <span class="edit-item-price">${formatMoney(item.unit_price)} / u</span>
                </div>
                <div class="edit-item-controls">
                    <button type="button" class="edit-qty-btn" onclick="updateEditItemQuantity(${item.product_id}, -1)">
                        <i class="fa-solid fa-minus"></i>
                    </button>
                    <span class="edit-qty-val">${item.quantity}</span>
                    <button type="button" class="edit-qty-btn" onclick="updateEditItemQuantity(${item.product_id}, 1)">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                    <span class="edit-item-subtotal">${formatMoney(subtotal)}</span>
                    <button type="button" class="edit-remove-btn" onclick="removeEditItem(${item.product_id})" title="Retirer cet article">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
    totalDisplay.textContent = formatMoney(total);
}

// Mettre à jour la quantité d'un article en cours d'édition
function updateEditItemQuantity(productId, delta) {
    if (!editingSale) return;
    const item = editingSale.items.find(i => i.product_id === productId);
    if (!item) return;

    if (delta > 0) {
        const prod = (window.allProducts || []).find(p => parseInt(p.id) === productId);
        const origQty = editingSale.originalQuantities[productId] || 0;
        const availableInStore = prod ? parseInt(prod.stock) : 0;
        const maxAllowed = origQty + availableInStore;

        if (item.quantity + delta > maxAllowed) {
            showEditAlert(`Stock magasin insuffisant pour « ${item.product_name} » (Disponible en rayon : ${availableInStore}, maximum pour cette vente : ${maxAllowed}).`);
            return;
        }
    }

    hideEditAlert();
    item.quantity += delta;
    if (item.quantity <= 0) {
        editingSale.items = editingSale.items.filter(i => i.product_id !== productId);
    }
    renderEditSaleItems();
}

// Retirer un article de la vente en cours d'édition
function removeEditItem(productId) {
    if (!editingSale) return;
    hideEditAlert();
    editingSale.items = editingSale.items.filter(i => i.product_id !== productId);
    renderEditSaleItems();
}

// Ajouter un article manquant dans la vente
function addMissingItemToSale() {
    if (!editingSale) return;
    const select = document.getElementById('edit-add-product-select');
    const productId = parseInt(select.value);

    if (!productId) {
        showEditAlert("Veuillez sélectionner un produit à ajouter.");
        return;
    }

    const prod = (window.allProducts || []).find(p => parseInt(p.id) === productId);
    if (!prod) return;

    const existingItem = editingSale.items.find(i => i.product_id === productId);
    const origQty = editingSale.originalQuantities[productId] || 0;
    const currentEditQty = existingItem ? existingItem.quantity : 0;
    const availableInStore = parseInt(prod.stock);
    const maxAllowed = origQty + availableInStore;

    if (currentEditQty + 1 > maxAllowed) {
        showEditAlert(`Stock insuffisant pour « ${prod.name} » (Disponible en rayon : ${availableInStore}).`);
        return;
    }

    hideEditAlert();

    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        editingSale.items.push({
            product_id: prod.id,
            product_name: prod.name,
            quantity: 1,
            unit_price: parseFloat(prod.price)
        });
    }

    select.value = '';
    renderEditSaleItems();
}

// Soumettre les modifications de la vente au serveur
async function submitSaleUpdate() {
    if (!editingSale) return;

    if (editingSale.items.length === 0) {
        showEditAlert("La vente doit comporter au moins un article.");
        return;
    }

    const selectedRadio = document.querySelector('input[name="edit_payment_method"]:checked');
    if (!selectedRadio) {
        showEditAlert("Veuillez choisir un moyen de paiement.");
        return;
    }
    const paymentMethod = selectedRadio.value;

    const saveBtn = document.getElementById('btn-save-sale-edit');
    const btnText = saveBtn.querySelector('.btn-text');
    const originalText = btnText.textContent;
    saveBtn.disabled = true;
    btnText.textContent = "Enregistrement...";

    const activePeriod = document.getElementById('sales-period-select')?.value || 'all';
    const activePayment = document.getElementById('sales-payment-select')?.value || 'all';
    const payload = {
        sale_id: editingSale.id,
        payment_method: paymentMethod,
        items: editingSale.items.map(item => ({
            id: item.product_id,
            quantity: item.quantity,
            unit_price: item.unit_price
        })),
        period: activePeriod,
        payment_filter: activePayment
    };

    try {
        const response = await fetch('index.php?route=api-pos-update-sale', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.csrfToken || ''
            },
            body: JSON.stringify(payload)
        });

        const data = await response.json();

        if (data.success) {
            showToast(data.message || 'Vente modifiée avec succès !');
            closeEditSaleModal();

            // Mettre à jour les données du POS en direct
            if (data.products) {
                window.allProducts = data.products;
                updateCatalogProductsStock(data.products);
            }
            if (data.sales) {
                updateSalesList(data.sales);
            }
            if (data.stats) {
                updateStats(data.stats);
            }
        } else {
            showEditAlert(data.message || 'Erreur lors de la mise à jour de la vente.');
        }
    } catch (err) {
        console.error(err);
        showEditAlert('Erreur de connexion au serveur.');
    } finally {
        saveBtn.disabled = false;
        btnText.textContent = originalText;
    }
}

// Raccourcis Clavier
document.addEventListener('keydown', (e) => {
    // Échap ferme le modal d'édition en priorité ou vide le panier
    if (e.key === 'Escape') {
        const editModal = document.getElementById('edit-sale-modal');
        if (editModal && !editModal.classList.contains('hidden')) {
            closeEditSaleModal();
            return;
        }
        if (cart.length > 0) {
            clearCart();
        }
    }

    // Entrée pour valider le panier (uniquement si le modal n'est pas ouvert)
    if (e.key === 'Enter') {
        const editModal = document.getElementById('edit-sale-modal');
        if (editModal && !editModal.classList.contains('hidden')) {
            return;
        }
        if (cart.length > 0) {
            processCheckout();
        }
    }
});

// Écouteurs directs sur les sélecteurs de filtre des ventes (période & type de paiement)
document.addEventListener('DOMContentLoaded', () => {
    const periodSelect = document.getElementById('sales-period-select');
    if (periodSelect) {
        periodSelect.addEventListener('change', () => {
            filterSalesHistory();
        });
    }
    const paymentSelect = document.getElementById('sales-payment-select');
    if (paymentSelect) {
        paymentSelect.addEventListener('change', () => {
            filterSalesHistory();
        });
    }
});

// Exposer explicitement toutes les fonctions au scope global window
window.openEditSaleModal = openEditSaleModal;
window.closeEditSaleModal = closeEditSaleModal;
window.renderEditSaleItems = renderEditSaleItems;
window.updateEditItemQuantity = updateEditItemQuantity;
window.removeEditItem = removeEditItem;
window.addMissingItemToSale = addMissingItemToSale;
window.submitSaleUpdate = submitSaleUpdate;
window.addToCart = addToCart;
window.updateQuantity = updateQuantity;
window.clearCart = clearCart;
window.processCheckout = processCheckout;
window.filterSalesHistory = filterSalesHistory;
window.updateSalesList = updateSalesList;

