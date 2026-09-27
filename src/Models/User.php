<?php
namespace Src\Models;

use Src\Database\DB;
use PDO;

class User {
    private int $id;
    private string $name;
    private string $email;
    private string $role;
    private int $roleId;

    /**
     * Recherche un utilisateur par son adresse email.
     * 
     * @param string $email
     * @return array|null Données de l'utilisateur ou null s'il n'existe pas.
     */
    public static function findByEmail(string $email): ?array {
        $db = DB::getInstance();
        $stmt = $db->prepare("
            SELECT u.*, r.name as role_name, p.name as pole_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN poles p ON u.pole_id = p.id
            WHERE u.email = :email
            LIMIT 1
        ");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Recherche un utilisateur par son identifiant unique.
     * 
     * @param int $id
     * @return array|null
     */
    public static function findById(int $id): ?array {
        $db = DB::getInstance();
        $stmt = $db->prepare("
            SELECT u.id, u.name, u.email, u.role_id, u.pole_id, r.name as role_name, p.name as pole_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN poles p ON u.pole_id = p.id
            WHERE u.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Récupère tous les utilisateurs (pour assigner des tâches).
     * 
     * @return array
     */
    public static function getAll(): array {
        $db = DB::getInstance();
        $stmt = $db->query("
            SELECT u.id, u.name, u.email, u.role_id, u.pole_id, r.name as role_name, p.name as pole_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN poles p ON u.pole_id = p.id
            ORDER BY u.name ASC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Crée un nouvel utilisateur.
     * 
     * @param array $data
     * @return int L'ID de l'utilisateur créé.
     */
    public static function create(array $data): int {
        $db = DB::getInstance();
        $stmt = $db->prepare("
            INSERT INTO users (name, email, password, role_id, pole_id)
            VALUES (:name, :email, :password, :role_id, :pole_id)
        ");
        $stmt->execute([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_BCRYPT),
            'role_id'  => $data['role_id'],
            'pole_id'  => $data['pole_id'] ?: null
        ]);
        return (int)$db->lastInsertId();
    }

    /**
     * Vérifie si un e-mail est déjà utilisé.
     * 
     * @param string $email
     * @return bool
     */
    public static function existsEmail(string $email): bool {
        $db = DB::getInstance();
        $stmt = $db->prepare("SELECT 1 FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Supprime un utilisateur par son identifiant unique.
     * 
     * @param int $id
     * @return bool
     */
    public static function delete(int $id): bool {
        $db = DB::getInstance();
        $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Met à jour le pôle d'un utilisateur.
     * 
     * @param int $userId
     * @param int|null $poleId
     * @return bool
     */
    public static function updatePole(int $userId, ?int $poleId): bool {
        $db = DB::getInstance();
        $stmt = $db->prepare("UPDATE users SET pole_id = :pole_id WHERE id = :id");
        return $stmt->execute([
            'id' => $userId,
            'pole_id' => $poleId
        ]);
    }

    /**
     * Met à jour le mot de passe d'un utilisateur et décoche le flag de changement obligatoire.
     * 
     * @param int $userId
     * @param string $password Mot de passe en clair (sera haché)
     * @return bool
     */
    public static function updatePassword(int $userId, string $password): bool {
        $db = DB::getInstance();
        $stmt = $db->prepare("UPDATE users SET password = :password, must_change_password = 0 WHERE id = :id");
        return $stmt->execute([
            'id' => $userId,
            'password' => password_hash($password, PASSWORD_BCRYPT)
        ]);
    }
}


