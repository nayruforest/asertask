-- Données de démonstration (développement local uniquement).
-- À importer une seule fois, sur une base vierge, après schema.sql (MariaDB).
-- Les dates sont relatives au jour de l'import. Personnes et montants fictifs.
SET NAMES utf8mb4;

-- Colonnes normalement ajoutées par la migration automatique de src/Database/DB.php
ALTER TABLE `tasks` ADD COLUMN IF NOT EXISTS `remark` TEXT NULL;
ALTER TABLE `tasks` ADD COLUMN IF NOT EXISTS `admin_remark` TEXT NULL;

START TRANSACTION;

-- ---------------------------------------------------------------------------
-- Utilisateurs (mot de passe de tous les comptes : password123)
-- ---------------------------------------------------------------------------
SET @pwd = '$2y$12$lemthCaeg98Bf9DQ0jsuIO6eUy27kaQUPmcIVEHazz5NT/rEt1J4S';

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role_id`, `pole_id`) VALUES
(10, 'Dev Démo',        'dev@example.org',     @pwd, 0, NULL),
(11, 'Camille Roussel', 'camille@example.org', @pwd, 2, 1),
(12, 'Nadia Benali',    'nadia@example.org',   @pwd, 2, 2),
(13, 'Hugo Lemoine',    'hugo@example.org',    @pwd, 2, 7),
(14, 'Inès Garnier',    'ines@example.org',    @pwd, 3, 1),
(15, 'Théo Marchand',   'theo@example.org',    @pwd, 3, 2),
(16, 'Sarah Petit',     'sarah@example.org',   @pwd, 3, 6),
(17, 'Yanis Morel',     'yanis@example.org',   @pwd, 3, 5),
(18, 'Élise Fontaine',  'elise@example.org',   @pwd, 3, 8);

UPDATE `users` SET `pole_id` = 4 WHERE `email` = 'admin@aser.org';
UPDATE `users` SET `pole_id` = 3 WHERE `email` IN ('responsable@aser.org', 'cm@aser.org');
-- Connexion directe, sans changement de mot de passe obligatoire
UPDATE `users` SET `must_change_password` = 0;

SET @admin = (SELECT `id` FROM `users` WHERE `email` = 'admin@aser.org');
SET @vp    = (SELECT `id` FROM `users` WHERE `email` = 'responsable@aser.org');
SET @cm    = (SELECT `id` FROM `users` WHERE `email` = 'cm@aser.org');

-- ---------------------------------------------------------------------------
-- Événements (passés, en cours, à venir, et un restreint au bureau)
-- ---------------------------------------------------------------------------
INSERT INTO `events` (`id`, `title`, `description`, `start_date`, `end_date`, `budget`, `is_restricted`, `created_by`, `created_at`) VALUES
(1, 'Soirée d''intégration', 'Accueil des nouveaux étudiants : jeux, buffet et concert.',
    CURDATE() - INTERVAL 60 DAY + INTERVAL 19 HOUR, CURDATE() - INTERVAL 59 DAY + INTERVAL 2 HOUR, 2500.00, 0, @vp, NOW() - INTERVAL 100 DAY),
(2, 'Tournoi inter-promos', 'Tournoi de futsal et de basket au gymnase.',
    CURDATE() - INTERVAL 20 DAY + INTERVAL 9 HOUR, CURDATE() - INTERVAL 20 DAY + INTERVAL 18 HOUR, 800.00, 0, 11, NOW() - INTERVAL 55 DAY),
(3, 'Collecte solidaire', 'Collecte de denrées et de vêtements dans le hall principal.',
    CURDATE() - INTERVAL 2 DAY + INTERVAL 9 HOUR, CURDATE() + INTERVAL 5 DAY + INTERVAL 18 HOUR, 300.00, 0, 12, NOW() - INTERVAL 30 DAY),
(4, 'Forum des partenaires', 'Rencontres entre étudiants et entreprises partenaires.',
    CURDATE() + INTERVAL 21 DAY + INTERVAL 9 HOUR, CURDATE() + INTERVAL 21 DAY + INTERVAL 17 HOUR, 1800.00, 0, @vp, NOW() - INTERVAL 25 DAY),
(5, 'Gala annuel', 'Dîner, remise de prix et soirée dansante.',
    CURDATE() + INTERVAL 75 DAY + INTERVAL 19 HOUR, CURDATE() + INTERVAL 76 DAY + INTERVAL 3 HOUR, 12000.00, 0, @admin, NOW() - INTERVAL 15 DAY),
(6, 'Séminaire du bureau', 'Bilan financier et préparation de la passation.',
    CURDATE() + INTERVAL 35 DAY + INTERVAL 10 HOUR, CURDATE() + INTERVAL 36 DAY + INTERVAL 17 HOUR, 950.00, 1, @admin, NOW() - INTERVAL 10 DAY);

-- ---------------------------------------------------------------------------
-- Tâches principales
-- ---------------------------------------------------------------------------
INSERT INTO `tasks` (`id`, `event_id`, `parent_id`, `title`, `description`, `due_date`, `status`, `assigned_to`, `remark`, `admin_remark`) VALUES
(1,  1, NULL, 'Réserver la salle', 'Salle de 300 personnes avec sonorisation.', CURDATE() - INTERVAL 80 DAY + INTERVAL 18 HOUR, 'done', 11, 'Caution récupérée.', NULL),
(2,  1, NULL, 'Promouvoir la soirée', 'Affiches et réseaux sociaux.', CURDATE() - INTERVAL 67 DAY + INTERVAL 18 HOUR, 'done', 12, NULL, NULL),
(3,  1, NULL, 'Clôturer les comptes', NULL, CURDATE() - INTERVAL 45 DAY + INTERVAL 18 HOUR, 'done', 13, NULL, 'Dépassement de 120 € sur le buffet.'),
(4,  2, NULL, 'Préparer le gymnase', 'Terrains, vestiaires et tables de marque.', CURDATE() - INTERVAL 21 DAY + INTERVAL 18 HOUR, 'done', 14, NULL, NULL),
(5,  2, NULL, 'Publier les résultats et les photos', NULL, CURDATE() - INTERVAL 10 DAY + INTERVAL 18 HOUR, 'doing', 15, 'Tri des photos en cours.', 'En retard : relancer le pôle Communication.'),
(6,  3, NULL, 'Tenir le stand de collecte', 'Permanences de 9h à 18h.', CURDATE() + INTERVAL 5 DAY + INTERVAL 18 HOUR, 'doing', @cm, NULL, NULL),
(7,  3, NULL, 'Livrer les dons à l''association', 'Prévoir un utilitaire.', CURDATE() + INTERVAL 8 DAY + INTERVAL 12 HOUR, 'todo', 14, NULL, NULL),
(8,  4, NULL, 'Confirmer les entreprises', 'Objectif : 15 entreprises.', CURDATE() + INTERVAL 7 DAY + INTERVAL 18 HOUR, 'doing', 16, '9 confirmations reçues.', NULL),
(9,  4, NULL, 'Aménager les stands', NULL, CURDATE() + INTERVAL 20 DAY + INTERVAL 18 HOUR, 'todo', 11, NULL, NULL),
(10, 4, NULL, 'Organiser les ateliers CV', NULL, CURDATE() + INTERVAL 18 DAY + INTERVAL 18 HOUR, 'todo', 17, NULL, NULL),
(11, 5, NULL, 'Choisir le lieu du gala', 'Comparer trois devis.', CURDATE() + INTERVAL 10 DAY + INTERVAL 18 HOUR, 'doing', @vp, NULL, 'Plafond fixé à 5 000 €.'),
(12, 5, NULL, 'Ouvrir la billetterie', NULL, CURDATE() + INTERVAL 40 DAY + INTERVAL 9 HOUR, 'todo', 13, NULL, NULL),
(13, 5, NULL, 'Trouver un traiteur', 'Prévoir des options végétariennes.', CURDATE() + INTERVAL 30 DAY + INTERVAL 18 HOUR, 'todo', NULL, 'À attribuer.', NULL),
(14, 6, NULL, 'Rédiger le bilan financier', NULL, CURDATE() + INTERVAL 28 DAY + INTERVAL 18 HOUR, 'doing', 13, NULL, 'Confidentiel jusqu''au séminaire.'),
(15, 6, NULL, 'Envoyer l''ordre du jour', NULL, CURDATE() + INTERVAL 30 DAY + INTERVAL 18 HOUR, 'todo', 18, NULL, NULL);

-- Sous-tâches
INSERT INTO `tasks` (`event_id`, `parent_id`, `title`, `due_date`, `status`, `assigned_to`, `remark`) VALUES
(1, 2,  'Créer l''affiche', CURDATE() - INTERVAL 75 DAY + INTERVAL 18 HOUR, 'done', 15, NULL),
(1, 2,  'Programmer les publications', CURDATE() - INTERVAL 70 DAY + INTERVAL 18 HOUR, 'done', 15, NULL),
(2, 4,  'Tracer les terrains', CURDATE() - INTERVAL 21 DAY + INTERVAL 12 HOUR, 'done', 14, NULL),
(2, 4,  'Installer la buvette', CURDATE() - INTERVAL 21 DAY + INTERVAL 16 HOUR, 'done', @cm, NULL),
(2, 5,  'Publier le classement', CURDATE() - INTERVAL 17 DAY + INTERVAL 18 HOUR, 'done', 15, NULL),
(2, 5,  'Mettre l''album en ligne', CURDATE() - INTERVAL 10 DAY + INTERVAL 18 HOUR, 'doing', 15, NULL),
(3, 6,  'Établir le planning des bénévoles', CURDATE() - INTERVAL 3 DAY + INTERVAL 18 HOUR, 'done', @cm, NULL),
(3, 6,  'Trier les dons chaque soir', CURDATE() + INTERVAL 5 DAY + INTERVAL 18 HOUR, 'doing', 14, 'Manque de cartons.'),
(4, 8,  'Relancer les entreprises sans réponse', CURDATE() + INTERVAL 3 DAY + INTERVAL 18 HOUR, 'doing', 16, NULL),
(4, 8,  'Collecter les logos', CURDATE() + INTERVAL 7 DAY + INTERVAL 18 HOUR, 'todo', 16, NULL),
(4, 9,  'Dessiner le plan des stands', CURDATE() + INTERVAL 14 DAY + INTERVAL 18 HOUR, 'todo', 14, NULL),
(4, 9,  'Louer les tables et les grilles', CURDATE() + INTERVAL 15 DAY + INTERVAL 18 HOUR, 'todo', 11, NULL),
(5, 11, 'Demander les devis', CURDATE() - INTERVAL 1 DAY + INTERVAL 18 HOUR, 'done', @vp, NULL),
(5, 11, 'Visiter les salles', CURDATE() + INTERVAL 6 DAY + INTERVAL 14 HOUR, 'todo', @cm, NULL),
(6, 14, 'Rassembler les factures', CURDATE() + INTERVAL 14 DAY + INTERVAL 18 HOUR, 'doing', 13, NULL);

-- Pôles des tâches principales, puis héritage par les sous-tâches
INSERT INTO `task_poles` (`task_id`, `pole_id`) VALUES
(1, 1), (2, 2), (2, 3), (3, 7), (4, 1), (4, 3), (5, 2), (6, 3), (6, 1), (7, 1),
(8, 6), (9, 1), (9, 6), (10, 5), (11, 3), (11, 4), (12, 7), (12, 2), (13, 3), (14, 7), (15, 8);
INSERT INTO `task_poles` (`task_id`, `pole_id`)
SELECT t.`id`, tp.`pole_id` FROM `tasks` t JOIN `task_poles` tp ON tp.`task_id` = t.`parent_id`;

-- ---------------------------------------------------------------------------
-- Produits : complète les 8 produits (ids 1 à 8) de schema.sql
-- ---------------------------------------------------------------------------
INSERT INTO `products` (`id`, `name`, `price`, `category`, `stock`) VALUES
(9,  'Café',               0.80, 'Boissons',   120),
(10, 'Jus d''orange',      1.80, 'Boissons',    24),
(11, 'Wrap végétarien',    3.80, 'Nourriture',  12),
(12, 'Part de pizza',      2.50, 'Nourriture',   0),
(13, 'Cookie',             1.20, 'Snacks',      35),
(14, 'Barre de céréales',  0.90, 'Snacks',       4),
(15, 'T-shirt ASER',      12.00, 'Goodies',     40),
(16, 'Tote bag ASER',      7.00, 'Goodies',      3);
UPDATE `products` SET `stock` = 3 WHERE `id` = 4;

-- Cas limites pour éprouver la mise en page de la caisse : noms longs ou très courts,
-- mot insécable, caractères spéciaux, gros prix, prix nul, rayon au nom long.
INSERT INTO `products` (`id`, `name`, `price`, `category`, `stock`) VALUES
(17, 'Thé',                                                                  0.50, 'Boissons', 9),
(18, 'Limonade artisanale citron, gingembre et menthe fraîche (33 cl)',      2.80, 'Boissons', 8),
(19, 'Chocolat chaud',                                                       1.20, 'Boissons', 60),
(20, 'Sirop à l''eau',                                                       0.30, 'Boissons', 200),
(21, 'Eau pétillante',                                                       1.10, 'Boissons', 0),
(22, 'Menu étudiant : sandwich au choix, boisson fraîche, dessert et café',  7.90, 'Nourriture', 25),
(23, 'Crêpe "maison" beurre & sucre',                                        2.00, 'Nourriture', 30),
(24, 'Quiche lorraine',                                                      3.20, 'Nourriture', 7),
(25, 'Salade de pâtes',                                                      4.20, 'Nourriture', 0),
(26, 'Panini trois fromages',                                                4.50, 'Nourriture', 18),
(27, 'M&M''s',                                                               1.30, 'Snacks', 45),
(28, 'Assortiment de viennoiseries à partager (croissants, pains au chocolat, brioches)', 14.50, 'Snacks', 5),
(29, 'Gaufre',                                                               1.50, 'Snacks', 1),
(30, 'Sweat à capuche ASER, édition anniversaire',                          35.00, 'Goodies', 9),
(31, 'Autocollant',                                                          0.10, 'Goodies', 1500),
(32, 'Gourde isotherme gravée',                                             18.00, 'Goodies', 0),
(33, 'Table de huit personnes pour le gala annuel',                       1240.00, 'Billetterie et réservations', 6),
(34, 'Place de gala, tarif adhérent',                                       45.00, 'Billetterie et réservations', 180),
(35, 'Place de gala, tarif extérieur',                                      60.00, 'Billetterie et réservations', 90),
(36, 'Entrée gratuite bénévole',                                             0.00, 'Billetterie et réservations', 40),
(37, 'Photocopie',                                                           0.05, 'Papeterie', 9999),
(38, 'Anticonstitutionnellement',                                            9.99, 'Papeterie', 12);

-- ---------------------------------------------------------------------------
-- Ventes : 45 derniers jours (hors week-ends) + aujourd'hui.
-- Tirage pseudo-aléatoire mais reproductible, basé sur CRC32.
-- ---------------------------------------------------------------------------
INSERT INTO `sales` (`total_amount`, `payment_method`, `created_at`)
SELECT 0,
       CASE WHEN CRC32(CONCAT('pay', d.seq, '-', n.seq)) % 100 < 60 THEN 'CB'
            WHEN CRC32(CONCAT('pay', d.seq, '-', n.seq)) % 100 < 92 THEN 'Especes'
            ELSE 'Mixte' END,
       CASE WHEN d.seq = 0
            -- Aujourd'hui : entre minuit et maintenant, jamais dans le futur
            THEN CURDATE() + INTERVAL FLOOR(TIME_TO_SEC(CURTIME()) * (CRC32(CONCAT('t', n.seq)) % 1000) / 1000) SECOND
            -- Jours passés : entre 9h et 18h
            ELSE CURDATE() - INTERVAL d.seq DAY + INTERVAL (32400 + CRC32(CONCAT('t', d.seq, '-', n.seq)) % 32400) SECOND
       END AS sold_at
FROM seq_0_to_45 d
JOIN seq_1_to_12 n ON n.seq <= 5 + CRC32(CONCAT('nb', d.seq)) % 8
WHERE d.seq = 0 OR WEEKDAY(CURDATE() - INTERVAL d.seq DAY) < 5
ORDER BY sold_at;

-- 1 à 3 produits distincts par vente (les goodies, ids 8/15/16, une unité à la fois)
INSERT INTO `sale_items` (`sale_id`, `product_id`, `quantity`, `unit_price`)
SELECT s.`id`, p.`id`,
       IF(p.`category` = 'Goodies', 1, 1 + CRC32(CONCAT('q', s.`id`, '-', k.seq)) % 2),
       p.`price`
FROM `sales` s
JOIN seq_0_to_2 k ON k.seq <= CRC32(CONCAT('k', s.`id`)) % 3
JOIN `products` p ON p.`id` = 1 + (CRC32(CONCAT('p', s.`id`)) + k.seq * 5) % 16;

-- Deux ventes hors norme : une longue liste d'articles, puis un très gros montant
INSERT INTO `sales` (`total_amount`, `payment_method`, `created_at`) VALUES (0, 'Mixte', NOW());
INSERT INTO `sale_items` (`sale_id`, `product_id`, `quantity`, `unit_price`)
SELECT LAST_INSERT_ID(), `id`, 3, `price` FROM `products` WHERE `id` IN (1, 3, 9, 18, 19, 22, 23, 26, 27, 28);
INSERT INTO `sales` (`total_amount`, `payment_method`, `created_at`) VALUES (0, 'CB', NOW());
INSERT INTO `sale_items` (`sale_id`, `product_id`, `quantity`, `unit_price`)
SELECT LAST_INSERT_ID(), `id`, 12, `price` FROM `products` WHERE `id` IN (33, 34);

UPDATE `sales` s
JOIN (SELECT `sale_id`, SUM(`quantity` * `unit_price`) AS total FROM `sale_items` GROUP BY `sale_id`) i ON i.`sale_id` = s.`id`
SET s.`total_amount` = i.total;

COMMIT;
