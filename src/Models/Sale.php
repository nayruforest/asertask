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
     * Récupère l'historique récent des ventes avec leurs items
     */
    public static function getRecent(int $limit = 20): array {
        $db = DB::getInstance();
        
        // PDO bindValue avec PARAM_INT pour LIMIT
        $stmt = $db->prepare("SELECT * FROM sales ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $sales = $stmt->fetchAll();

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
            $items = $stmtItems->fetchAll();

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
     * Récupère les ventes détaillées pour l'export selon une période donnée
     * @param string $period 'today', 'last_week', 'last_month', 'all'
     */
    public static function getForExport(string $period = 'all'): array {
        $db = DB::getInstance();
        $whereClause = "";
        
        switch ($period) {
            case 'today':
                $whereClause = "WHERE DATE(s.created_at) = CURDATE()";
                break;
            case 'last_week':
                $whereClause = "WHERE DATE(s.created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                break;
            case 'last_month':
                $whereClause = "WHERE DATE(s.created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'all':
            default:
                $whereClause = "";
                break;
        }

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

        $stmt = $db->query($sql);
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
}
