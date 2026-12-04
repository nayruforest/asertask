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
        $selectedPeriod = $_GET['period'] ?? 'all';
        $allowedPeriods = ['today', 'last_week', 'last_month', 'all'];
        if (!in_array($selectedPeriod, $allowedPeriods, true)) {
            $selectedPeriod = 'all';
        }

        $selectedPayment = $_GET['payment_method'] ?? 'all';
        $allowedPayments = ['CB', 'Especes', 'Mixte', 'all'];
        if (!in_array($selectedPayment, $allowedPayments, true)) {
            $selectedPayment = 'all';
        }

        $products = Product::getAll();
        $recentSales = Sale::getRecent(100, $selectedPeriod, $selectedPayment);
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
            'selectedPeriod' => $selectedPeriod,
            'selectedPayment' => $selectedPayment,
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
            $period = $data['period'] ?? 'all';
            $paymentFilter = $data['payment_filter'] ?? $data['payment_method_filter'] ?? 'all';
            $sales = Sale::getRecent(100, $period, $paymentFilter);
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
            $period = $data['period'] ?? 'all';
            $paymentFilter = $data['payment_filter'] ?? $data['payment_method_filter'] ?? 'all';
            $sales = Sale::getRecent(100, $period, $paymentFilter);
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
     * API pour récupérer les ventes récentes et les stats selon une période et un mode de paiement
     * @param string $period 'today', 'last_week', 'last_month', 'all'
     * @param string $paymentMethod 'CB', 'Especes', 'Mixte', 'all'
     */
    public function getSalesData(string $period = 'all', string $paymentMethod = 'all'): array {
        try {
            $allowedPeriods = ['today', 'last_week', 'last_month', 'all'];
            if (!in_array($period, $allowedPeriods, true)) {
                $period = 'all';
            }

            $allowedPayments = ['CB', 'Especes', 'Mixte', 'all'];
            if (!in_array($paymentMethod, $allowedPayments, true)) {
                $paymentMethod = 'all';
            }

            $limit = ($period === 'all' && $paymentMethod === 'all') ? 100 : 200;
            $sales = Sale::getRecent($limit, $period, $paymentMethod);
            $stats = Sale::getStats();
            $products = Product::getAll();
            
            return [
                'success' => true,
                'period' => $period,
                'payment_method' => $paymentMethod,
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
     * @param string $paymentMethod Mode de paiement ('CB', 'Especes', 'Mixte', 'all')
     */
    public function export(string $period, string $paymentMethod = 'all'): void {
        $allowedPayments = ['CB', 'Especes', 'Mixte', 'all'];
        if (!in_array($paymentMethod, $allowedPayments, true)) {
            $paymentMethod = 'all';
        }

        $sales = Sale::getForExport($period, $paymentMethod);
        
        $paymentSuffix = ($paymentMethod !== 'all') ? "_" . strtolower($paymentMethod) : "";
        $filename = "export_ventes_" . $period . $paymentSuffix . "_" . date('Ymd_His') . ".csv";
        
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

    /**
     * Affiche le rapport d'inventaire au format grille Excel (quotidien, hebdomadaire ou mensuel)
     * @param string $periodType 'daily', 'weekly' ou 'monthly'
     * @param string $date Date au format YYYY-MM-DD
     * @param string $week Semaine au format YYYY-Www (ex: 2026-W42)
     * @param string $month Mois au format YYYY-MM (ex: 2026-11)
     */
    public function inventoryReport(string $periodType = 'daily', string $date = '', string $week = '', string $month = ''): void {
        if (!\Src\Controllers\AuthController::isLoggedIn()) {
            header('Location: index.php?route=login');
            exit;
        }

        $periodData = $this->resolveReportPeriod($periodType, $date, $week, $month);
        $report = Sale::getInventoryReport($periodData['startDate'], $periodData['endDate'], $periodData['periodType']);

        includeView('pos_inventory_report', [
            'report' => $report,
            'periodType' => $periodData['periodType'],
            'date' => $periodData['date'],
            'week' => $periodData['week'],
            'month' => $periodData['month'],
            'startDate' => $periodData['startDate'],
            'endDate' => $periodData['endDate'],
            'prevDate' => $periodData['prevDate'],
            'nextDate' => $periodData['nextDate'],
            'prevWeek' => $periodData['prevWeek'],
            'nextWeek' => $periodData['nextWeek'],
            'prevMonth' => $periodData['prevMonth'],
            'nextMonth' => $periodData['nextMonth'],
            'weekNumber' => $periodData['weekNumber'],
            'year' => $periodData['year']
        ]);
    }

    /**
     * Exporte le rapport d'inventaire au format CSV compatible Excel (quotidien, hebdomadaire ou mensuel)
     * @param string $periodType 'daily', 'weekly' ou 'monthly'
     * @param string $date Date au format YYYY-MM-DD
     * @param string $week Semaine au format YYYY-Www
     * @param string $month Mois au format YYYY-MM
     */
    public function exportInventoryReport(string $periodType = 'daily', string $date = '', string $week = '', string $month = ''): void {
        if (!\Src\Controllers\AuthController::isLoggedIn()) {
            header('HTTP/1.1 403 Forbidden');
            echo "Accès refusé.";
            exit;
        }

        $periodData = $this->resolveReportPeriod($periodType, $date, $week, $month);
        $report = Sale::getInventoryReport($periodData['startDate'], $periodData['endDate'], $periodData['periodType']);

        $type = $periodData['periodType'];
        $periodStart = date('d/m/Y', strtotime($periodData['startDate']));
        $periodEnd = date('d/m/Y', strtotime($periodData['endDate']));
        $monthsFr = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

        $csv = [
            'daily' => [
                'filename' => "rapport_inventaire_quotidien_" . $periodData['date'] . ".csv",
                'title' => "RAPPORT QUOTIDIEN D'INVENTAIRE ET DE CAISSE - ASER POS",
                'period' => "Date de l'inventaire : " . date('d/m/Y', strtotime($periodData['date'])),
                'initialHeader' => 'Stock Initial (Théorique)',
                'soldHeader' => 'Quantité Vendue (Jour)',
                'recapTitle' => "RÉCAPITULATIF DES ENCAISSEMENTS DU JOUR"
            ],
            'weekly' => [
                'filename' => "rapport_inventaire_hebdo_" . $periodData['week'] . ".csv",
                'title' => "RAPPORT HEBDOMADAIRE D'INVENTAIRE ET DE CAISSE - ASER POS",
                'period' => "Période : Semaine " . $periodData['weekNumber'] . " (du " . $periodStart . " au " . $periodEnd . ")",
                'initialHeader' => 'Stock Début Semaine (Théorique)',
                'soldHeader' => 'Quantité Vendue (Semaine)',
                'recapTitle' => "RÉCAPITULATIF DES ENCAISSEMENTS DE LA SEMAINE"
            ],
            'monthly' => [
                'filename' => "rapport_inventaire_mensuel_" . $periodData['month'] . ".csv",
                'title' => "RAPPORT MENSUEL D'INVENTAIRE ET DE CAISSE - ASER POS",
                'period' => "Période : " . $monthsFr[(int)date('n', strtotime($periodData['startDate']))] . " " . date('Y', strtotime($periodData['startDate'])) . " (du " . $periodStart . " au " . $periodEnd . ")",
                'initialHeader' => 'Stock Début Mois (Théorique)',
                'soldHeader' => 'Quantité Vendue (Mois)',
                'recapTitle' => "RÉCAPITULATIF DES ENCAISSEMENTS DU MOIS"
            ]
        ][$type];
        $filename = $csv['filename'];

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        // BOM UTF-8 pour Excel
        fputs($output, "\xEF\xBB\xBF");

        // Titre et métadonnées
        fputcsv($output, [$csv['title']], ';');
        fputcsv($output, [$csv['period']], ';');
        fputcsv($output, ["Généré le : " . date('d/m/Y à H:i') . " par " . ($_SESSION['user_name'] ?? 'Utilisateur')], ';');
        fputcsv($output, [], ';');

        // En-tête du tableau principal
        $initialHeader = $csv['initialHeader'];
        $soldHeader = $csv['soldHeader'];

        fputcsv($output, [
            'ID / Réf',
            'Catégorie',
            'Désignation Produit',
            'Prix Unitaire (€)',
            $initialHeader,
            $soldHeader,
            'Chiffre d\'Affaires (€)',
            'Stock Restant (Système)',
            'Comptage Physique Réel',
            'Écart Constaté',
            'Observations / Notes'
        ], ';');

        $totalInitialStock = 0;
        $totalSold = 0;
        $totalCA = 0.0;
        $totalCurrentStock = 0;

        foreach ($report['products'] as $prod) {
            $totalInitialStock += (int)$prod['initial_stock'];
            $totalSold += (int)$prod['qty_sold'];
            $totalCA += (float)$prod['revenue'];
            $totalCurrentStock += (int)$prod['current_stock'];

            fputcsv($output, [
                $prod['id'],
                $prod['category'],
                $prod['name'],
                number_format((float)$prod['price'], 2, ',', ''),
                $prod['initial_stock'],
                $prod['qty_sold'],
                number_format((float)$prod['revenue'], 2, ',', ''),
                $prod['current_stock'],
                '',
                '',
                ''
            ], ';');
        }

        // Ligne Total Inventaire
        fputcsv($output, [
            'TOTAL',
            '',
            count($report['products']) . ' références',
            '',
            $totalInitialStock,
            $totalSold,
            number_format($totalCA, 2, ',', ''),
            $totalCurrentStock,
            '',
            '',
            ''
        ], ';');

        fputcsv($output, [], ';');
        fputcsv($output, [], ';');

        // Ventilation des encaissements
        $recapTitle = $csv['recapTitle'];

        fputcsv($output, [$recapTitle], ';');
        fputcsv($output, ['Moyen de Paiement', 'Nombre de Transactions', 'Montant Total (€)'], ';');

        foreach ($report['payments'] as $method => $data) {
            $label = $method === 'Especes' ? 'Espèces' : $method;
            fputcsv($output, [
                $label,
                $data['count'],
                number_format((float)$data['amount'], 2, ',', '')
            ], ';');
        }

        fputcsv($output, [
            'TOTAL ENCAISSEMENTS',
            $report['totalTransactions'],
            number_format((float)$report['totalRevenue'], 2, ',', '')
        ], ';');

        fclose($output);
    }

    /**
     * Calcule et normalise les bornes de la période du rapport (jour, semaine ISO ou mois civil)
     * ainsi que les liens de navigation précédent / suivant pour chaque type de période.
     */
    private function resolveReportPeriod(string $periodType, string $date, string $week, string $month = ''): array {
        if (!in_array($periodType, ['daily', 'weekly', 'monthly'], true)) {
            $periodType = 'daily';
        }

        $parseDate = static function (string $value): ?\DateTime {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return null;
            }
            $dt = \DateTime::createFromFormat('!Y-m-d', $value);
            return ($dt && $dt->format('Y-m-d') === $value) ? $dt : null;
        };
        $requestedDate = $parseDate($date);

        if ($periodType === 'weekly') {
            if (!preg_match('/^(\d{4})-W(\d{1,2})$/', $week, $m) || (int)$m[2] < 1 || (int)$m[2] > 53) {
                preg_match('/^(\d{4})-W(\d{1,2})$/', date('o-\WW'), $m);
            }
            $start = (new \DateTime())->setISODate((int)$m[1], (int)$m[2], 1)->setTime(0, 0);
            $end = (clone $start)->modify('+6 days');
        } elseif ($periodType === 'monthly') {
            if (!preg_match('/^(\d{4})-(\d{2})$/', $month, $m) || (int)$m[2] < 1 || (int)$m[2] > 12) {
                $month = date('Y-m');
            }
            $start = new \DateTime($month . '-01');
            $end = (clone $start)->modify('last day of this month');
        } else {
            $start = $requestedDate ?? new \DateTime(date('Y-m-d'));
            $end = clone $start;
        }

        // Date « d'ancrage » : la date demandée si elle tombe dans la période, sinon le début de la période
        $anchor = ($requestedDate && $requestedDate >= $start && $requestedDate <= $end) ? $requestedDate : clone $start;

        $weekStart = (clone $anchor)->modify('monday this week');
        $monthStart = (clone $anchor)->modify('first day of this month');

        return [
            'periodType' => $periodType,
            'date' => $anchor->format('Y-m-d'),
            'week' => $anchor->format('o-\WW'),
            'month' => $anchor->format('Y-m'),
            'startDate' => $start->format('Y-m-d'),
            'endDate' => $end->format('Y-m-d'),
            'weekNumber' => (int)$anchor->format('W'),
            'year' => (int)$anchor->format('o'),
            'prevDate' => (clone $anchor)->modify('-1 day')->format('Y-m-d'),
            'nextDate' => (clone $anchor)->modify('+1 day')->format('Y-m-d'),
            'prevWeek' => (clone $weekStart)->modify('-7 days')->format('o-\WW'),
            'nextWeek' => (clone $weekStart)->modify('+7 days')->format('o-\WW'),
            'prevMonth' => (clone $monthStart)->modify('-1 month')->format('Y-m'),
            'nextMonth' => (clone $monthStart)->modify('+1 month')->format('Y-m')
        ];
    }
}
