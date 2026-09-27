<?php
namespace Src\Models;

use Src\Database\DB;
use PDO;

class Product {
    /**
     * Récupère tous les produits triés par catégorie puis par nom
     */
    public static function getAll(): array {
        $db = DB::getInstance();
        $stmt = $db->query("SELECT * FROM products ORDER BY category ASC, name ASC");
        return $stmt->fetchAll();
    }
    
    /**
     * Récupère un produit par son ID
     */
    public static function getById(int $id): ?array {
        $db = DB::getInstance();
        $stmt = $db->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $product = $stmt->fetch();
        return $product ?: null;
    }

    /**
     * Met à jour la quantité en stock d'un produit
     */
    public static function updateStock(int $id, int $newStock): bool {
        $db = DB::getInstance();
        $stmt = $db->prepare("UPDATE products SET stock = :stock WHERE id = :id");
        return $stmt->execute([
            'stock' => $newStock,
            'id' => $id
        ]);
    }

    /**
     * Met à jour les stocks de plusieurs produits en une seule transaction
     * @param array $items Tableau d'éléments ['id' => int, 'stock' => int]
     * @return bool
     */
    public static function updateMultipleStocks(array $items): bool {
        if (empty($items)) {
            return true;
        }
        $db = DB::getInstance();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("UPDATE products SET stock = :stock WHERE id = :id");
            foreach ($items as $item) {
                $stmt->execute([
                    'stock' => (int)$item['stock'],
                    'id' => (int)$item['id']
                ]);
            }
            $db->commit();
            return true;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }


    /**
     * Crée un nouveau produit en base de données
     */
    public static function createProduct(array $data): int {
        $db = DB::getInstance();
        $stmt = $db->prepare("INSERT INTO products (name, price, category, stock) VALUES (:name, :price, :category, :stock)");
        $stmt->execute([
            'name' => $data['name'],
            'price' => $data['price'],
            'category' => $data['category'],
            'stock' => $data['stock']
        ]);
        return (int)$db->lastInsertId();
    }

    /**
     * Supprime un produit de la base de données
     */
    public static function deleteProduct(int $id): bool {
        $db = DB::getInstance();
        $stmt = $db->prepare("DELETE FROM products WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
