<?php
namespace Src\Controllers;

use Src\Models\Product;
use Src\Models\Sale;

class PosController {
    
    /**
     * Affiche l'interface du point de vente
     * Les données initiales sont passées à la vue
     */
    public function index(): void {
        $products = Product::getAll();
        $recentSales = Sale::getRecent(20);
        $stats = Sale::getStats();

        // Grouper les produits par catégorie pour l'affichage
        $productsByCategory = [];
        foreach ($products as $product) {
            $productsByCategory[$product['category']][] = $product;
        }

        // On passe à la fonction existante `includeView` définie dans index.php
        includeView('pos', [
            'allProducts' => $products,
            'products' => $products,
            'productsByCategory' => $productsByCategory,
            'recentSales' => $recentSales,
            'stats' => $stats
        ]);
    }

    /**
     * Traite le paiement du panier (API)
     * @param array $data Données de la requête POST (json décodé ou $_POST)
     * @return array
     */
    public function checkout(array $data): array {
        try {
            // Si les données sont envoyées en JSON, elles pourraient être dans $_POST ou php://input
            // Ici on attend un tableau PHP normalisé
            if (empty($data['items']) || empty($data['payment_method']) || empty($data['total_amount'])) {
                return ['success' => false, 'message' => 'Données du panier incomplètes.'];
            }

            $allowedPaymentMethods = ['CB', 'Especes', 'Mixte'];
            if (!in_array($data['payment_method'], $allowedPaymentMethods, true)) {
                return ['success' => false, 'message' => 'Moyen de paiement non valide.'];
            }

            // Normalisation des items s'ils sont envoyés en string JSON
            if (is_string($data['items'])) {
                $data['items'] = json_decode($data['items'], true);
            }

            $saleId = Sale::create([
                'items' => $data['items'],
                'payment_method' => $data['payment_method'],
                'total_amount' => (float)$data['total_amount']
            ]);

            // Retourner également les nouvelles données pour mise à jour de l'UI
            $sales = Sale::getRecent(20);
            $stats = Sale::getStats();
            $products = Product::getAll();

            return [
                'success' => true,
                'message' => 'Vente enregistrée avec succès.',
                'sale_id' => $saleId,
                'sales' => $sales,
                'stats' => $stats,
                'products' => $products
            ];
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'Stock insuffisant') !== false) {
                return ['success' => false, 'message' => $e->getMessage()];
            }
            error_log("Erreur PosController::checkout: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de l\'enregistrement de la vente.'];
        }
    }

    /**
     * API pour mettre à jour une vente existante (moyen de paiement et/ou articles)
     * @param array $data Données de la requête POST
     * @return array
     */
    public function updateSale(array $data): array {
        try {
            if (!\Src\Controllers\AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentification requise.'];
            }

            if (empty($data['sale_id'])) {
                return ['success' => false, 'message' => 'Identifiant de vente manquant.'];
            }

            $saleId = (int)$data['sale_id'];

            if (empty($data['payment_method'])) {
                return ['success' => false, 'message' => 'Moyen de paiement requis.'];
            }

            $allowedPaymentMethods = ['CB', 'Especes', 'Mixte'];
            if (!in_array($data['payment_method'], $allowedPaymentMethods, true)) {
                return ['success' => false, 'message' => 'Moyen de paiement non valide.'];
            }

            // Normalisation des items s'ils sont envoyés en string JSON
            if (is_string($data['items'] ?? null)) {
                $data['items'] = json_decode($data['items'], true);
            }

            if (empty($data['items']) || !is_array($data['items'])) {
                return ['success' => false, 'message' => 'La vente doit contenir au moins un article.'];
            }

            Sale::update($saleId, [
                'payment_method' => $data['payment_method'],
                'items' => $data['items']
            ]);

            // Récupérer les ventes récentes, stats et produits mis à jour
            $sales = Sale::getRecent(20);
            $stats = Sale::getStats();
            $products = Product::getAll();
            $productsByCategory = [];
            foreach ($products as $p) {
                $productsByCategory[$p['category']][] = $p;
            }

            return [
                'success' => true,
                'message' => 'Vente #' . str_pad((string)$saleId, 4, '0', STR_PAD_LEFT) . ' modifiée avec succès.',
                'sale_id' => $saleId,
                'sales' => $sales,
                'stats' => $stats,
                'products' => $products,
                'productsByCategory' => $productsByCategory
            ];
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'Stock insuffisant') !== false) {
                return ['success' => false, 'message' => $e->getMessage()];
            }
            error_log("Erreur PosController::updateSale: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage() ?: 'Erreur lors de la mise à jour de la vente.'];
        }
    }

    /**
     * API pour récupérer les détails d'une vente spécifique
     * @param int $saleId
     * @return array
     */
    public function getSaleDetails(int $saleId): array {
        try {
            if (!\Src\Controllers\AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentification requise.'];
            }

            $sale = Sale::getById($saleId);
            if (!$sale) {
                return ['success' => false, 'message' => 'Vente introuvable.'];
            }

            return [
                'success' => true,
                'sale' => $sale
            ];
        } catch (\Exception $e) {
            error_log("Erreur PosController::getSaleDetails: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la récupération de la vente.'];
        }
    }

    /**
     * API pour récupérer les ventes récentes et les stats
     */
    public function getSalesData(): array {
        try {
            $sales = Sale::getRecent(20);
            $stats = Sale::getStats();
            $products = Product::getAll();
            
            return [
                'success' => true,
                'sales' => $sales,
                'stats' => $stats,
                'products' => $products
            ];
        } catch (\Exception $e) {
            error_log("Erreur PosController::getSalesData: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la récupération des données.'];
        }
    }

    /**
     * Exporte les ventes au format CSV
     * @param string $period Période de l'export ('today', 'last_week', 'last_month', 'all')
     */
    public function export(string $period): void {
        $sales = Sale::getForExport($period);
        
        $filename = "export_ventes_" . $period . "_" . date('Ymd_His') . ".csv";
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Ajout du BOM pour qu'Excel reconnaisse l'UTF-8 directement
        fputs($output, "\xEF\xBB\xBF");
        
        // En-têtes du CSV (séparateur point-virgule pour Excel FR)
        fputcsv($output, [
            'ID Vente',
            'Date',
            'Heure',
            'Moyen de Paiement',
            'Total Vente (€)',
            'Catégorie Produit',
            'Produit',
            'Quantité',
            'Prix Unitaire (€)',
            'Sous-total (€)'
        ], ';');
        
        foreach ($sales as $sale) {
            $date = date('d/m/Y', strtotime($sale['sale_date']));
            $time = date('H:i:s', strtotime($sale['sale_date']));
            
            fputcsv($output, [
                $sale['sale_id'],
                $date,
                $time,
                $sale['payment_method'],
                number_format((float)$sale['total_amount'], 2, ',', ''),
                $sale['product_category'],
                $sale['product_name'],
                $sale['quantity'],
                number_format((float)$sale['unit_price'], 2, ',', ''),
                number_format((float)$sale['subtotal'], 2, ',', '')
            ], ';');
        }
        
        fclose($output);
    }

    /**
     * API pour mettre à jour le stock d'un produit (API)
     * @param array $data Données de la requête POST
     * @return array
     */
    public function updateStock(array $data): array {
        try {
            // Vérification de sécurité des droits (Administrateur = 1, Pôle Logistique = 1)
            if (!\Src\Controllers\AuthController::isLoggedIn() || 
                (!\Src\Controllers\AuthController::requireRole(1) && $_SESSION['user_pole_id'] !== 1)) {
                return ['success' => false, 'message' => 'Accès refusé. Autorisation insuffisante.'];
            }

            if (empty($data['product_id']) || !isset($data['stock'])) {
                return ['success' => false, 'message' => 'Données incomplètes.'];
            }

            $productId = (int)$data['product_id'];
            $stock = (int)$data['stock'];

            if ($stock < 0) {
                return ['success' => false, 'message' => 'La quantité en stock ne peut pas être négative.'];
            }

            $product = Product::getById($productId);
            if (!$product) {
                return ['success' => false, 'message' => 'Produit introuvable.'];
            }

            $success = Product::updateStock($productId, $stock);

            if ($success) {
                // Renvoyer les produits mis à jour pour rafraîchir l'interface
                $products = Product::getAll();
                $productsByCategory = [];
                foreach ($products as $p) {
                    $productsByCategory[$p['category']][] = $p;
                }

                return [
                    'success' => true,
                    'message' => 'Stock mis à jour avec succès.',
                    'product_id' => $productId,
                    'new_stock' => $stock,
                    'productsByCategory' => $productsByCategory
                ];
            } else {
                return ['success' => false, 'message' => 'Erreur lors de la mise à jour en base de données.'];
            }

        } catch (\Exception $e) {
            error_log("Erreur PosController::updateStock: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la mise à jour du stock.'];
        }
    }

    /**
     * API pour mettre à jour les stocks de plusieurs produits par lot (Batch Update)
     * @param array $data Données de la requête POST ({ items: [{ id: 1, stock: 10 }, ...] })
     * @return array
     */
    public function batchUpdateStock(array $data): array {
        try {
            // Vérification de sécurité des droits (Administrateur = 1, Pôle Logistique = 1)
            if (!\Src\Controllers\AuthController::isLoggedIn() || 
                (!\Src\Controllers\AuthController::requireRole(1) && ($_SESSION['user_pole_id'] ?? 0) !== 1)) {
                return ['success' => false, 'message' => 'Accès refusé. Autorisation insuffisante.'];
            }

            if (empty($data['items']) || !is_array($data['items'])) {
                return ['success' => false, 'message' => 'Aucun produit à mettre à jour.'];
            }

            $itemsToUpdate = [];
            foreach ($data['items'] as $item) {
                if (!isset($item['id']) || !isset($item['stock'])) {
                    continue;
                }
                $id = (int)$item['id'];
                $stock = (int)$item['stock'];
                if ($stock < 0) {
                    return ['success' => false, 'message' => 'La quantité en stock ne peut pas être négative.'];
                }
                $itemsToUpdate[] = [
                    'id' => $id,
                    'stock' => $stock
                ];
            }

            if (empty($itemsToUpdate)) {
                return ['success' => false, 'message' => 'Données invalides.'];
            }

            Product::updateMultipleStocks($itemsToUpdate);

            // Renvoyer les produits mis à jour pour rafraîchir l'interface
            $products = Product::getAll();
            $productsByCategory = [];
            foreach ($products as $p) {
                $productsByCategory[$p['category']][] = $p;
            }

            return [
                'success' => true,
                'message' => count($itemsToUpdate) . ' produit(s) mis à jour avec succès.',
                'updated_count' => count($itemsToUpdate),
                'productsByCategory' => $productsByCategory
            ];

        } catch (\Exception $e) {
            error_log("Erreur PosController::batchUpdateStock: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la mise à jour des stocks.'];
        }
    }

    /**
     * Affiche l'interface de gestion des stocks du Point de Vente
     */
    public function stock(): void {
        if (!\Src\Controllers\AuthController::isLoggedIn() || 
            (!\Src\Controllers\AuthController::requireRole(1) && ($_SESSION['user_pole_id'] ?? 0) !== 1)) {
            header('Location: index.php?route=pos');
            exit;
        }

        $products = Product::getAll();
        
        $productsByCategory = [];
        $categories = [];
        foreach ($products as $product) {
            $productsByCategory[$product['category']][] = $product;
            if (!in_array($product['category'], $categories)) {
                $categories[] = $product['category'];
            }
        }
        sort($categories);

        includeView('pos_stock', [
            'products' => $products,
            'productsByCategory' => $productsByCategory,
            'categories' => $categories
        ]);
    }

    /**
     * API pour créer un produit (Admin)
     * @param array $data Données du formulaire POST
     * @return array
     */
    public function createProduct(array $data): array {
        try {
            if (!\Src\Controllers\AuthController::isLoggedIn() || !\Src\Controllers\AuthController::requireRole(1)) {
                return ['success' => false, 'message' => 'Accès refusé.'];
            }

            $name = trim($data['name'] ?? '');
            $category = trim($data['category'] ?? '');
            $price = isset($data['price']) ? (float)$data['price'] : -1.0;
            $stock = isset($data['stock']) ? (int)$data['stock'] : -1;

            if (empty($name)) {
                return ['success' => false, 'message' => 'Le nom du produit est obligatoire.'];
            }
            if (empty($category)) {
                return ['success' => false, 'message' => 'La catégorie est obligatoire.'];
            }
            if ($price < 0) {
                return ['success' => false, 'message' => 'Le prix doit être positif ou nul.'];
            }
            if ($stock < 0) {
                return ['success' => false, 'message' => 'Le stock initial doit être positif ou nul.'];
            }

            $productId = Product::createProduct([
                'name' => $name,
                'category' => $category,
                'price' => $price,
                'stock' => $stock
            ]);

            return [
                'success' => true,
                'message' => 'Produit créé avec succès.',
                'product' => [
                    'id' => $productId,
                    'name' => $name,
                    'category' => $category,
                    'price' => $price,
                    'stock' => $stock
                ]
            ];
        } catch (\Exception $e) {
            error_log("Erreur PosController::createProduct: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la création du produit.'];
        }
    }

    /**
     * API pour supprimer un produit (Admin)
     * @param array $data Contient l'ID du produit
     * @return array
     */
    public function deleteProduct(array $data): array {
        try {
            if (!\Src\Controllers\AuthController::isLoggedIn() || !\Src\Controllers\AuthController::requireRole(1)) {
                return ['success' => false, 'message' => 'Accès refusé.'];
            }

            if (empty($data['product_id'])) {
                return ['success' => false, 'message' => 'ID produit manquant.'];
            }

            $productId = (int)$data['product_id'];

            $success = Product::deleteProduct($productId);

            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Produit supprimé avec succès.'
                ];
            } else {
                return ['success' => false, 'message' => 'Impossible de supprimer le produit.'];
            }
        } catch (\PDOException $pdoEx) {
            if ($pdoEx->getCode() == '23000') {
                return ['success' => false, 'message' => 'Impossible de supprimer ce produit car il est lié à des ventes existantes. Vous pouvez plutôt mettre son stock à 0.'];
            }
            error_log("Erreur BDD PosController::deleteProduct: " . $pdoEx->getMessage());
            return ['success' => false, 'message' => 'Erreur de base de données lors de la suppression.'];
        } catch (\Exception $e) {
            error_log("Erreur PosController::deleteProduct: " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur inattendue est survenue.'];
        }
    }
}
