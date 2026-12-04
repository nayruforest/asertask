<?php
namespace Src\Models;

use Src\Database\DB;
use PDO;

class Sale {
    /**
     * Enregistre une nouvelle vente
     */
    public static function create(array $data): int {
        $db = DB::getInstance();
        $db->beginTransaction();
        
        try {
            // 1. Insérer la vente globale
            $stmt = $db->prepare("INSERT INTO sales (total_amount, payment_method) VALUES (:total, :payment)");
            $stmt->execute([
                'total' => $data['total_amount'],
                'payment' => $data['payment_method']
            ]);
            $saleId = $db->lastInsertId();

            // 2. Insérer les articles de la vente
            $stmtItem = $db->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price) VALUES (:sale_id, :product_id, :quantity, :price)");
            
            foreach ($data['items'] as $item) {
                // Vérifier le produit pour avoir le bon prix (sécurité)
                $product = Product::getById((int)$item['id']);
                if (!$product) continue;
                
                // Vérifier le stock
                if ($product['stock'] < (int)$item['quantity']) {
                    throw new \Exception("Stock insuffisant pour le produit : " . $product['name'] . " (Disponible : " . $product['stock'] . ")");
                }

                $stmtItem->execute([
                    'sale_id' => $saleId,
                    'product_id' => $product['id'],
                    'quantity' => (int)$item['quantity'],
                    'price' => $product['price']
                ]);

                // Mettre à jour le stock
                $newStock = $product['stock'] - (int)$item['quantity'];
                Product::updateStock($product['id'], $newStock);
            }
            
            $db->commit();
            return (int)$saleId;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Récupère l'historique récent des ventes avec leurs items selon une période et un mode de paiement optionnels
     * @param int $limit Nombre max de ventes (0 = pas de limite)
     * @param string $period 'today', 'last_week', 'last_month', 'all'
     * @param string $paymentMethod 'CB', 'Especes', 'Mixte', 'all'
     * @return array
     */
    public static function getRecent(int $limit = 50, string $period = 'all', string $paymentMethod = 'all'): array {
        $db = DB::getInstance();
        $conditions = [];
        $params = [];
        
        switch ($period) {
            case 'today':
                $conditions[] = "DATE(created_at) = CURDATE()";
                break;
            case 'last_week':
                $conditions[] = "DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                break;
            case 'last_month':
                $conditions[] = "DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'all':
            default:
                break;
        }

        if ($paymentMethod !== 'all' && in_array($paymentMethod, ['CB', 'Especes', 'Mixte'], true)) {
            $conditions[] = "payment_method = :payment_method";
            $params[':payment_method'] = $paymentMethod;
        }

        $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

        $sql = "SELECT * FROM sales $whereClause ORDER BY created_at DESC, id DESC";
        if ($limit > 0) {
            $sql .= " LIMIT :limit";
        }
        $stmt = $db->prepare($sql);
        foreach ($params as $paramName => $paramValue) {
            $stmt->bindValue($paramName, $paramValue);
        }
        if ($limit > 0) {
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        }
        $stmt->execute();
        $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($sales) {
            $saleIds = array_column($sales, 'id');
            $placeholders = implode(',', array_fill(0, count($saleIds), '?'));
            
            // Récupérer tous les items pour ces ventes
            $stmtItems = $db->prepare("
                SELECT si.*, p.name as product_name, p.category 
                FROM sale_items si 
                JOIN products p ON si.product_id = p.id 
                WHERE si.sale_id IN ($placeholders)
            ");
            $stmtItems->execute($saleIds);
            $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

            // Grouper par vente
            $itemsBySale = [];
            foreach ($items as $item) {
                $itemsBySale[$item['sale_id']][] = $item;
            }

            // Attacher aux ventes
            foreach ($sales as &$sale) {
                $sale['items'] = $itemsBySale[$sale['id']] ?? [];
            }
        }
        
        return $sales;
    }

    /**
     * Calcule le total des ventes pour la journée et le mois en cours
     */
    public static function getStats(): array {
        $db = DB::getInstance();
        $today = date('Y-m-d');
        $month = date('Y-m');

        // Total du jour
        $stmtToday = $db->prepare("SELECT SUM(total_amount) as total FROM sales WHERE DATE(created_at) = :today");
        $stmtToday->execute(['today' => $today]);
        $totalToday = $stmtToday->fetchColumn() ?: 0;

        // Total du mois
        $stmtMonth = $db->prepare("SELECT SUM(total_amount) as total FROM sales WHERE DATE_FORMAT(created_at, '%Y-%m') = :month");
        $stmtMonth->execute(['month' => $month]);
        $totalMonth = $stmtMonth->fetchColumn() ?: 0;

        return [
            'today' => (float)$totalToday,
            'month' => (float)$totalMonth
        ];
    }

    /**
     * Récupère les ventes détaillées pour l'export selon une période et un mode de paiement donnés
     * @param string $period 'today', 'last_week', 'last_month', 'all'
     * @param string $paymentMethod 'CB', 'Especes', 'Mixte', 'all'
     */
    public static function getForExport(string $period = 'all', string $paymentMethod = 'all'): array {
        $db = DB::getInstance();
        $conditions = [];
        $params = [];
        
        switch ($period) {
            case 'today':
                $conditions[] = "DATE(s.created_at) = CURDATE()";
                break;
            case 'last_week':
                $conditions[] = "DATE(s.created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                break;
            case 'last_month':
                $conditions[] = "DATE(s.created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'all':
            default:
                break;
        }

        if ($paymentMethod !== 'all' && in_array($paymentMethod, ['CB', 'Especes', 'Mixte'], true)) {
            $conditions[] = "s.payment_method = :payment_method";
            $params[':payment_method'] = $paymentMethod;
        }

        $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

        $sql = "
            SELECT 
                s.id as sale_id,
                s.created_at as sale_date,
                s.payment_method,
                s.total_amount,
                si.quantity,
                si.unit_price,
                (si.quantity * si.unit_price) as subtotal,
                p.name as product_name,
                p.category as product_category
            FROM sales s
            JOIN sale_items si ON s.id = si.sale_id
            JOIN products p ON si.product_id = p.id
            $whereClause
            ORDER BY s.created_at DESC, s.id DESC
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère une vente par son ID avec ses articles
     */
    public static function getById(int $id): ?array {
        $db = DB::getInstance();
        $stmt = $db->prepare("SELECT * FROM sales WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $sale = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$sale) {
            return null;
        }

        $stmtItems = $db->prepare("
            SELECT si.*, p.name as product_name, p.category, p.stock as current_stock, p.price as current_price 
            FROM sale_items si 
            JOIN products p ON si.product_id = p.id 
            WHERE si.sale_id = :sale_id
        ");
        $stmtItems->execute(['sale_id' => $id]);
        $sale['items'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        return $sale;
    }

    /**
     * Met à jour une vente existante (moyen de paiement et/ou articles)
     * et ajuste automatiquement les stocks des produits impactés.
     */
    public static function update(int $saleId, array $data): bool {
        $db = DB::getInstance();
        $db->beginTransaction();

        try {
            // 1. Verrouiller et vérifier l'existence de la vente
            $stmt = $db->prepare("SELECT * FROM sales WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $saleId]);
            $sale = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$sale) {
                throw new \Exception("Vente #$saleId introuvable.");
            }

            // 2. Récupérer les articles actuels de la vente
            $stmtOldItems = $db->prepare("SELECT product_id, quantity, unit_price FROM sale_items WHERE sale_id = :sale_id");
            $stmtOldItems->execute(['sale_id' => $saleId]);
            $oldItems = $stmtOldItems->fetchAll(PDO::FETCH_ASSOC);

            // Dictionnaires des anciennes quantités et prix par produit
            $oldQtyMap = [];
            $oldPriceMap = [];
            foreach ($oldItems as $item) {
                $pid = (int)$item['product_id'];
                $oldQtyMap[$pid] = (int)$item['quantity'];
                $oldPriceMap[$pid] = (float)$item['unit_price'];
            }

            // Dictionnaire des nouvelles quantités par produit
            $newQtyMap = [];
            foreach ($data['items'] as $item) {
                $pid = (int)($item['id'] ?? $item['product_id'] ?? 0);
                $qty = (int)($item['quantity'] ?? 0);
                if ($pid <= 0 || $qty <= 0) {
                    continue;
                }
                if (!isset($newQtyMap[$pid])) {
                    $newQtyMap[$pid] = 0;
                }
                $newQtyMap[$pid] += $qty;
            }

            if (empty($newQtyMap)) {
                throw new \Exception("La vente doit contenir au moins un article.");
            }

            // 3. Calculer tous les product_ids concernés
            $allProductIds = array_unique(array_merge(array_keys($oldQtyMap), array_keys($newQtyMap)));

            $totalAmount = 0.0;
            $preparedItemsToInsert = [];

            // 4. Ajuster les stocks et préparer les nouveaux articles
            foreach ($allProductIds as $pid) {
                $stmtProd = $db->prepare("SELECT id, name, price, stock FROM products WHERE id = :id FOR UPDATE");
                $stmtProd->execute(['id' => $pid]);
                $product = $stmtProd->fetch(PDO::FETCH_ASSOC);
                if (!$product) {
                    throw new \Exception("Produit ID $pid introuvable.");
                }

                $oldQty = $oldQtyMap[$pid] ?? 0;
                $newQty = $newQtyMap[$pid] ?? 0;
                $diff = $newQty - $oldQty; // si > 0 : plus d'articles vendus -> décrémenter stock ; si < 0 : articles retirés -> réincrémenter stock

                if ($diff > 0 && (int)$product['stock'] < $diff) {
                    throw new \Exception("Stock insuffisant pour « " . $product['name'] . " » (Disponible en rayon : " . $product['stock'] . ", Requis en supplément : " . $diff . ").");
                }

                // Ajuster le stock si nécessaire
                if ($diff !== 0) {
                    $newStock = (int)$product['stock'] - $diff;
                    $stmtUpdateStock = $db->prepare("UPDATE products SET stock = :stock WHERE id = :id");
                    $stmtUpdateStock->execute(['stock' => $newStock, 'id' => $pid]);
                }

                // Si le produit est présent dans la nouvelle version de la vente
                if ($newQty > 0) {
                    // Conserver le prix d'origine s'il existait déjà, sinon utiliser le prix actuel du produit
                    $unitPrice = isset($oldPriceMap[$pid]) ? $oldPriceMap[$pid] : (float)$product['price'];
                    $subtotal = $unitPrice * $newQty;
                    $totalAmount += $subtotal;

                    $preparedItemsToInsert[] = [
                        'sale_id' => $saleId,
                        'product_id' => $pid,
                        'quantity' => $newQty,
                        'unit_price' => $unitPrice
                    ];
                }
            }

            // 5. Mettre à jour la vente globale
            $stmtUpdateSale = $db->prepare("UPDATE sales SET total_amount = :total, payment_method = :payment WHERE id = :id");
            $stmtUpdateSale->execute([
                'total' => $totalAmount,
                'payment' => $data['payment_method'],
                'id' => $saleId
            ]);

            // 6. Remplacer les sale_items
            $stmtDeleteItems = $db->prepare("DELETE FROM sale_items WHERE sale_id = :sale_id");
            $stmtDeleteItems->execute(['sale_id' => $saleId]);

            $stmtInsertItem = $db->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price) VALUES (:sale_id, :product_id, :quantity, :unit_price)");
            foreach ($preparedItemsToInsert as $itemToInsert) {
                $stmtInsertItem->execute($itemToInsert);
            }

            $db->commit();
            return true;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Récupère le rapport complet d'inventaire et des ventes pour une période donnée (quotidienne ou hebdomadaire)
     * @param string $startDate Date de début au format YYYY-MM-DD
     * @param string $endDate Date de fin au format YYYY-MM-DD
     * @param string $periodType 'daily' ou 'weekly'
     * @return array
     */
    public static function getInventoryReport(string $startDate, string $endDate, string $periodType = 'daily'): array {
        $db = DB::getInstance();

        // 1. Liste de tous les produits avec quantités vendues et CA sur la période
        $sql = "
            SELECT 
                p.id,
                p.name,
                p.category,
                p.price,
                p.stock as current_stock,
                COALESCE(period_sales.qty_sold, 0) as qty_sold,
                COALESCE(period_sales.revenue, 0) as revenue
            FROM products p
            LEFT JOIN (
                SELECT 
                    si.product_id,
                    SUM(si.quantity) as qty_sold,
                    SUM(si.quantity * si.unit_price) as revenue
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.id
                WHERE DATE(s.created_at) >= :start_date AND DATE(s.created_at) <= :end_date
                GROUP BY si.product_id
            ) period_sales ON p.id = period_sales.product_id
            ORDER BY p.category ASC, p.name ASC
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
        $rawProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $products = [];
        $totalSoldQty = 0;
        $totalRevenue = 0.0;
        $productsByCategory = [];

        foreach ($rawProducts as $prod) {
            $qtySold = (int)$prod['qty_sold'];
            $revenue = (float)$prod['revenue'];
            $currentStock = (int)$prod['current_stock'];
            
            // Stock estimé en début de période
            $initialStock = $currentStock + $qtySold;

            $itemData = [
                'id' => (int)$prod['id'],
                'name' => $prod['name'],
                'category' => $prod['category'] ?: 'Général',
                'price' => (float)$prod['price'],
                'current_stock' => $currentStock,
                'initial_stock' => $initialStock,
                'qty_sold' => $qtySold,
                'revenue' => $revenue
            ];

            $products[] = $itemData;
            $productsByCategory[$itemData['category']][] = $itemData;
            $totalSoldQty += $qtySold;
            $totalRevenue += $revenue;
        }

        // 2. Ventilation des encaissements par moyen de paiement sur la période
        $stmtPayments = $db->prepare("
            SELECT 
                payment_method,
                COUNT(id) as transaction_count,
                COALESCE(SUM(total_amount), 0) as total_amount
            FROM sales
            WHERE DATE(created_at) >= :start_date AND DATE(created_at) <= :end_date
            GROUP BY payment_method
        ");
        $stmtPayments->execute([
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
        $paymentsRaw = $stmtPayments->fetchAll(PDO::FETCH_ASSOC);

        $payments = [
            'CB' => ['count' => 0, 'amount' => 0.0],
            'Especes' => ['count' => 0, 'amount' => 0.0],
            'Mixte' => ['count' => 0, 'amount' => 0.0]
        ];

        $totalTransactions = 0;
        foreach ($paymentsRaw as $p) {
            $method = $p['payment_method'];
            if (isset($payments[$method])) {
                $payments[$method]['count'] = (int)$p['transaction_count'];
                $payments[$method]['amount'] = (float)$p['total_amount'];
            }
            $totalTransactions += (int)$p['transaction_count'];
        }

        return [
            'periodType' => $periodType,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'date' => $startDate,
            'products' => $products,
            'productsByCategory' => $productsByCategory,
            'totalSoldQty' => $totalSoldQty,
            'totalRevenue' => $totalRevenue,
            'totalTransactions' => $totalTransactions,
            'payments' => $payments
        ];
    }

    /**
     * Récupère le rapport complet d'inventaire et des ventes pour une journée donnée (compatibilité)
     * @param string $date Date au format YYYY-MM-DD
     * @return array
     */
    public static function getDailyInventoryReport(string $date): array {
        return self::getInventoryReport($date, $date, 'daily');
    }
}
