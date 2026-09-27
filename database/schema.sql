-- 1. Table des Rôles
CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `description` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Table des Utilisateurs
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role_id` INT NOT NULL,
    `pole_id` INT DEFAULT NULL,
    `must_change_password` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_user_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Table des Événements
CREATE TABLE IF NOT EXISTS `events` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `start_date` DATETIME NOT NULL,
    `end_date` DATETIME NOT NULL,
    `budget` DECIMAL(10, 2) DEFAULT 0.00,
    `is_restricted` TINYINT(1) NOT NULL DEFAULT 0,
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_event_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Table des Tâches (avec auto-référencement pour 2 niveaux de tâches)
CREATE TABLE IF NOT EXISTS `tasks` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `event_id` INT NOT NULL,
    `parent_id` INT DEFAULT NULL, -- NULL pour une tâche principale, ID parent pour une sous-tâche
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `due_date` DATETIME NOT NULL,
    `status` ENUM('todo', 'doing', 'done') DEFAULT 'todo',
    `assigned_to` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_task_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_task_parent` FOREIGN KEY (`parent_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_task_assignee` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion des Rôles par Défaut
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE=CONCAT(@@SQL_MODE, ',NO_AUTO_VALUE_ON_ZERO');
INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(0, 'Développeur', 'Accès technique total et administration système (Super Admin)'),
(1, 'Administrateur', 'Accès complet : budget, événements, tâches, archivage'),
(2, 'Vice-Président', 'Organisation : création de tâches, suivi des échéances'),
(3, 'Chargé de mission', 'Action : consultation et mise à jour simple des tâches')
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`), `description`=VALUES(`description`);
SET SQL_MODE=@OLD_SQL_MODE;

-- Insertion de comptes de test par défaut
-- Mot de passe pour tous les comptes de test : "password123"
-- Haché avec bcrypt : $2y$12$lemthCaeg98Bf9DQ0jsuIO6eUy27kaQUPmcIVEHazz5NT/rEt1J4S
INSERT INTO `users` (`name`, `email`, `password`, `role_id`) VALUES
('Maxime', 'admin@aser.org', '$2y$12$lemthCaeg98Bf9DQ0jsuIO6eUy27kaQUPmcIVEHazz5NT/rEt1J4S', 1),
('Lucas', 'responsable@aser.org', '$2y$12$lemthCaeg98Bf9DQ0jsuIO6eUy27kaQUPmcIVEHazz5NT/rEt1J4S', 2),
('Laura', 'cm@aser.org', '$2y$12$lemthCaeg98Bf9DQ0jsuIO6eUy27kaQUPmcIVEHazz5NT/rEt1J4S', 3)
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `name`=VALUES(`name`), `role_id`=VALUES(`role_id`);

-- 6. Table des Pôles
CREATE TABLE IF NOT EXISTS `poles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Table de liaison entre les Tâches et les Pôles
CREATE TABLE IF NOT EXISTS `task_poles` (
    `task_id` INT NOT NULL,
    `pole_id` INT NOT NULL,
    PRIMARY KEY (`task_id`, `pole_id`),
    CONSTRAINT `fk_task_poles_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_task_poles_pole` FOREIGN KEY (`pole_id`) REFERENCES `poles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion des Pôles par Défaut
INSERT INTO `poles` (`id`, `name`) VALUES
(1, 'Logistique'),
(2, 'Communication'),
(3, 'Event'),
(4, 'Présidence'),
(5, 'Réussite'),
(6, 'Partenariat'),
(7, 'Trésorerie'),
(8, 'Secrétariat')
ON DUPLICATE KEY UPDATE `name`=`name`;

-- Ajout de la contrainte de clé étrangère pour le pôle de l'utilisateur
ALTER TABLE `users` ADD CONSTRAINT `fk_user_pole` FOREIGN KEY (`pole_id`) REFERENCES `poles` (`id`) ON DELETE SET NULL;

-- 8. Table des Produits (POS)
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    `category` VARCHAR(100) DEFAULT 'General',
    `stock` INT NOT NULL DEFAULT 50
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Table des Ventes (POS)
CREATE TABLE IF NOT EXISTS `sales` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `total_amount` DECIMAL(10, 2) NOT NULL,
    `payment_method` ENUM('CB', 'Especes', 'Mixte') NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Table des Items de la vente (POS)
CREATE TABLE IF NOT EXISTS `sale_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sale_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10, 2) NOT NULL,
    CONSTRAINT `fk_sale_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sale_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion de quelques produits de test
INSERT INTO `products` (`name`, `price`, `category`) VALUES
('Coca-Cola', 1.50, 'Boissons'),
('Ice Tea', 1.50, 'Boissons'),
('Eau Cristaline', 1.00, 'Boissons'),
('Sandwich Jambon-Beurre', 3.50, 'Nourriture'),
('Croque Monsieur', 4.00, 'Nourriture'),
('Chips Lays', 1.20, 'Snacks'),
('Barre Twix', 1.00, 'Snacks'),
('Pins ASER', 5.00, 'Goodies')
ON DUPLICATE KEY UPDATE `price`=`price`;

-- 11. Table des Réinitialisations de mot de passe
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(150) NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL UNIQUE,
    `expires_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_token_hash` (`token_hash`),
    INDEX `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

