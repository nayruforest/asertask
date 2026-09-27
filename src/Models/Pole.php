<?php
namespace Src\Models;

use Src\Database\DB;
use PDO;

class Pole {
    /**
     * Récupère tous les pôles.
     * 
     * @return array
     */
    public static function getAll(): array {
        $db = DB::getInstance();
        $stmt = $db->query("SELECT id, name FROM poles ORDER BY name ASC");
        return $stmt->fetchAll();
    }
}
