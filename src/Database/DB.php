<?php
namespace Src\Database;

use PDO;
use PDOException;

/**
 * Classe de gestion de la connexion à la base de données (Singleton).
 */
class DB {
    private static ?PDO $instance = null;

    /**
     * Empêche l'instanciation externe de la classe.
     */
    private function __construct() {}

    /**
     * Récupère l'unique instance de la connexion PDO.
     * 
     * @return PDO
     * @throws PDOException
     */
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                
                $options = [
                    // Déclenche une exception en cas d'erreur SQL
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    // Retourne les données sous forme de tableau associatif par défaut
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Désactive la simulation des requêtes préparées pour la sécurité (évite les failles SQLi)
                    PDO::ATTR_EMULATE_PREPARES => false,
                    // Assure la connexion persistante si nécessaire (optionnel, mis à false par défaut)
                    PDO::ATTR_PERSISTENT => false
                ];

                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                
                // Migration automatique pour les colonnes de remarques et les tables des pôles
                try {
                    $stmt = self::$instance->query("SHOW COLUMNS FROM tasks LIKE 'remark'");
                    if (!$stmt->fetch()) {
                        self::$instance->exec("ALTER TABLE tasks ADD COLUMN remark TEXT NULL");
                    }
                    $stmt2 = self::$instance->query("SHOW COLUMNS FROM tasks LIKE 'admin_remark'");
                    if (!$stmt2->fetch()) {
                        self::$instance->exec("ALTER TABLE tasks ADD COLUMN admin_remark TEXT NULL");
                    }

                    // Table des pôles
                    self::$instance->exec("
                        CREATE TABLE IF NOT EXISTS `poles` (
                            `id` INT AUTO_INCREMENT PRIMARY KEY,
                            `name` VARCHAR(100) NOT NULL UNIQUE
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");

                    // Table de liaison
                    self::$instance->exec("
                        CREATE TABLE IF NOT EXISTS `task_poles` (
                            `task_id` INT NOT NULL,
                            `pole_id` INT NOT NULL,
                            PRIMARY KEY (`task_id`, `pole_id`),
                            CONSTRAINT `fk_task_poles_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
                            CONSTRAINT `fk_task_poles_pole` FOREIGN KEY (`pole_id`) REFERENCES `poles` (`id`) ON DELETE CASCADE
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");

                    // Insertion des pôles par défaut
                    self::$instance->exec("
                        INSERT INTO poles (id, name) VALUES 
                        (1, 'Logistique'),
                        (2, 'Communication'),
                        (3, 'Event'),
                        (4, 'Présidence'),
                        (5, 'Réussite'),
                        (6, 'Partenariat'),
                        (7, 'Trésorerie'),
                        (8, 'Secrétariat')
                        ON DUPLICATE KEY UPDATE name = VALUES(name)
                    ");

                    // Table des utilisateurs : ajout de la colonne pole_id
                    $stmtUserPole = self::$instance->query("SHOW COLUMNS FROM users LIKE 'pole_id'");
                    if (!$stmtUserPole->fetch()) {
                        self::$instance->exec("
                            ALTER TABLE users 
                            ADD COLUMN pole_id INT NULL,
                            ADD CONSTRAINT fk_user_pole FOREIGN KEY (pole_id) REFERENCES poles(id) ON DELETE SET NULL
                        ");
                    }

                    // Table des événements : ajout de la colonne is_restricted
                    $stmtEventRestricted = self::$instance->query("SHOW COLUMNS FROM events LIKE 'is_restricted'");
                    if (!$stmtEventRestricted->fetch()) {
                        self::$instance->exec("
                            ALTER TABLE events 
                            ADD COLUMN is_restricted TINYINT(1) NOT NULL DEFAULT 0
                        ");
                    }

                    // Table des produits : ajout de la colonne stock
                    $stmtProductStock = self::$instance->query("SHOW COLUMNS FROM products LIKE 'stock'");
                    if (!$stmtProductStock->fetch()) {
                        self::$instance->exec("
                            ALTER TABLE products 
                            ADD COLUMN stock INT NOT NULL DEFAULT 50
                        ");
                    }

                    // Table des réinitialisations de mot de passe
                    self::$instance->exec("
                        CREATE TABLE IF NOT EXISTS `password_resets` (
                            `id` INT AUTO_INCREMENT PRIMARY KEY,
                            `email` VARCHAR(150) NOT NULL,
                            `token_hash` VARCHAR(64) NOT NULL UNIQUE,
                            `expires_at` DATETIME NOT NULL,
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            INDEX `idx_token_hash` (`token_hash`),
                            INDEX `idx_email` (`email`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");

                    // Rôle Développeur (Super Admin avec id = 0)
                    self::$instance->exec("SET SESSION sql_mode = CONCAT(@@sql_mode, ',NO_AUTO_VALUE_ON_ZERO')");
                    $stmtRole0 = self::$instance->query("SELECT id FROM roles WHERE id = 0");
                    if (!$stmtRole0->fetch()) {
                        $stmtCheckDev = self::$instance->query("SELECT id FROM roles WHERE name = 'Développeur'");
                        $existingDev = $stmtCheckDev->fetch();
                        if ($existingDev) {
                            self::$instance->exec("UPDATE roles SET id = 0 WHERE name = 'Développeur'");
                        } else {
                            self::$instance->exec("
                                INSERT INTO roles (id, name, description) 
                                VALUES (0, 'Développeur', 'Accès technique total et administration système (Super Admin)')
                            ");
                        }
                    }

                    // Table de limitation des requêtes (Rate Limiting)
                    self::$instance->exec("
                        CREATE TABLE IF NOT EXISTS `rate_limits` (
                            `id` INT AUTO_INCREMENT PRIMARY KEY,
                            `action` VARCHAR(50) NOT NULL,
                            `ip_address` VARCHAR(45) NOT NULL,
                            `attempts` INT NOT NULL DEFAULT 1,
                            `first_attempt_at` DATETIME NOT NULL,
                            `last_attempt_at` DATETIME NOT NULL,
                            INDEX `idx_action_ip` (`action`, `ip_address`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");
                } catch (\Throwable $e) {
                    error_log("Erreur lors de la migration automatique de la base de données : " . $e->getMessage());
                }
            } catch (PDOException $e) {
                // En production, il ne faut jamais afficher les détails de l'exception de connexion (pour ne pas divulguer les mots de passe)
                // On loggue l'erreur en interne et on affiche un message générique
                error_log("Erreur de connexion PDO : " . $e->getMessage());
                throw new PDOException("Une erreur est survenue lors de la connexion à la base de données.");
            }
        }

        return self::$instance;
    }

    /**
     * Empêche le clonage de l'instance.
     */
    private function __clone() {}

    /**
     * Empêche la désérialisation de l'instance.
     */
    public function __wakeup() {
        throw new \Exception("Impossible de désérialiser une instance de DB.");
    }
}
