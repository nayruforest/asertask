<?php
namespace Src\Models;

use Src\Database\DB;
use PDO;

class PasswordReset {
    /**
     * Génère un nouveau jeton cryptographique pour une adresse email,
     * l'enregistre haché en base de données et retourne le jeton en clair.
     *
     * @param string $email
     * @return string Jeton brut en clair à inclure dans l'URL
     */
    public static function createToken(string $email): string {
        $db = DB::getInstance();

        // 1. Nettoyer les anciens jetons pour cet utilisateur
        self::deleteForEmail($email);

        // 2. Générer un jeton cryptographiquement sécurisé (64 caractères hexadécimaux)
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        // 3. Calculer la date d'expiration (1 heure par défaut)
        $lifetime = defined('PASSWORD_RESET_LIFETIME') ? PASSWORD_RESET_LIFETIME : 3600;
        $expiresAt = date('Y-m-d H:i:s', time() + $lifetime);

        // 4. Insérer en base de données
        $stmt = $db->prepare("
            INSERT INTO password_resets (email, token_hash, expires_at)
            VALUES (:email, :token_hash, :expires_at)
        ");
        $stmt->execute([
            'email'      => $email,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt
        ]);

        return $rawToken;
    }

    /**
     * Recherche et valide un jeton en clair.
     * Retourne les données de la ligne si valide et non expiré, null sinon.
     *
     * @param string $rawToken
     * @return array|null
     */
    public static function findByToken(string $rawToken): ?array {
        if (empty($rawToken)) {
            return null;
        }

        $tokenHash = hash('sha256', $rawToken);
        $db = DB::getInstance();

        $stmt = $db->prepare("
            SELECT * FROM password_resets 
            WHERE token_hash = :token_hash AND expires_at > NOW() 
            LIMIT 1
        ");
        $stmt->execute(['token_hash' => $tokenHash]);
        $record = $stmt->fetch();

        return $record ?: null;
    }

    /**
     * Supprime tous les jetons associés à une adresse email.
     *
     * @param string $email
     * @return bool
     */
    public static function deleteForEmail(string $email): bool {
        $db = DB::getInstance();
        $stmt = $db->prepare("DELETE FROM password_resets WHERE email = :email");
        return $stmt->execute(['email' => $email]);
    }

    /**
     * Supprime un jeton précis après son utilisation.
     *
     * @param string $rawToken
     * @return bool
     */
    public static function deleteByToken(string $rawToken): bool {
        if (empty($rawToken)) {
            return false;
        }
        $tokenHash = hash('sha256', $rawToken);
        $db = DB::getInstance();
        $stmt = $db->prepare("DELETE FROM password_resets WHERE token_hash = :token_hash");
        return $stmt->execute(['token_hash' => $tokenHash]);
    }

    /**
     * Nettoie les jetons expirés en base de données.
     */
    public static function cleanExpired(): void {
        $db = DB::getInstance();
        $db->exec("DELETE FROM password_resets WHERE expires_at <= NOW()");
    }
}

