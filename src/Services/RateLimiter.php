<?php
namespace Src\Services;

use Src\Database\DB;
use PDO;

/**
 * Service de limitation du taux de requêtes (Rate Limiting)
 * Protège l'application contre les attaques par force brute (login)
 * et le spam de courriels (réinitialisation de mot de passe).
 */
class RateLimiter {

    /**
     * Récupère l'adresse IP du client de manière fiable.
     * 
     * @return string
     */
    public static function getClientIp(): string {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        // Si le serveur est derrière un reverse-proxy de confiance (ex: Nginx sur Plesk)
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ipList = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $firstIp = trim($ipList[0]);
            if (filter_var($firstIp, FILTER_VALIDATE_IP)) {
                $ip = $firstIp;
            }
        } elseif (!empty($_SERVER['HTTP_CLIENT_IP']) && filter_var($_SERVER['HTTP_CLIENT_IP'], FILTER_VALIDATE_IP)) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        }

        return $ip;
    }

    /**
     * Vérifie si l'adresse IP cliente a dépassé le quota pour une action donnée.
     * 
     * @param string $action Nom de l'action ('login', 'forgot-password', etc.)
     * @param int $maxAttempts Nombre maximal d'essais autorisés
     * @param int $decaySeconds Période de verrouillage en secondes (défaut : 15 min = 900s)
     * @return bool True si autorisé, False si bloqué
     */
    public static function check(string $action, int $maxAttempts = 5, int $decaySeconds = 900): bool {
        $ip = self::getClientIp();
        $db = DB::getInstance();

        try {
            $stmt = $db->prepare("
                SELECT attempts, first_attempt_at 
                FROM rate_limits 
                WHERE action = :action AND ip_address = :ip
                LIMIT 1
            ");
            $stmt->execute(['action' => $action, 'ip' => $ip]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$record) {
                return true;
            }

            $firstAttemptTime = strtotime($record['first_attempt_at']);
            $now = time();

            // Si la fenêtre de temps est expirée, on nettoie l'ancien enregistrement
            if (($now - $firstAttemptTime) >= $decaySeconds) {
                self::clear($action);
                return true;
            }

            // Vérifier si le nombre de tentatives dépasse le maximum
            return ((int)$record['attempts'] < $maxAttempts);
        } catch (\Throwable $e) {
            error_log("RateLimiter check error: " . $e->getMessage());
            return true; // Ne pas bloquer l'utilisateur si la table rencontre un incident
        }
    }

    /**
     * Enregistre une tentative infructueuse.
     * 
     * @param string $action
     * @param int $decaySeconds
     */
    public static function hit(string $action, int $decaySeconds = 900): void {
        $ip = self::getClientIp();
        $db = DB::getInstance();

        try {
            $stmt = $db->prepare("
                SELECT id, attempts, first_attempt_at 
                FROM rate_limits 
                WHERE action = :action AND ip_address = :ip
                LIMIT 1
            ");
            $stmt->execute(['action' => $action, 'ip' => $ip]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            $now = date('Y-m-d H:i:s');

            if ($record) {
                $firstAttemptTime = strtotime($record['first_attempt_at']);
                if ((time() - $firstAttemptTime) >= $decaySeconds) {
                    // Réinitialiser la fenêtre
                    $stmtUpdate = $db->prepare("
                        UPDATE rate_limits 
                        SET attempts = 1, first_attempt_at = :now, last_attempt_at = :now 
                        WHERE id = :id
                    ");
                    $stmtUpdate->execute(['now' => $now, 'id' => $record['id']]);
                } else {
                    // Incrémenter les tentatives
                    $stmtUpdate = $db->prepare("
                        UPDATE rate_limits 
                        SET attempts = attempts + 1, last_attempt_at = :now 
                        WHERE id = :id
                    ");
                    $stmtUpdate->execute(['now' => $now, 'id' => $record['id']]);
                }
            } else {
                // Créer un nouvel enregistrement
                $stmtInsert = $db->prepare("
                    INSERT INTO rate_limits (action, ip_address, attempts, first_attempt_at, last_attempt_at) 
                    VALUES (:action, :ip, 1, :now, :now)
                ");
                $stmtInsert->execute(['action' => $action, 'ip' => $ip, 'now' => $now]);
            }
        } catch (\Throwable $e) {
            error_log("RateLimiter hit error: " . $e->getMessage());
        }
    }

    /**
     * Réinitialise le compteur après un succès (ex: connexion réussie).
     * 
     * @param string $action
     */
    public static function clear(string $action): void {
        $ip = self::getClientIp();
        $db = DB::getInstance();

        try {
            $stmt = $db->prepare("DELETE FROM rate_limits WHERE action = :action AND ip_address = :ip");
            $stmt->execute(['action' => $action, 'ip' => $ip]);
        } catch (\Throwable $e) {
            error_log("RateLimiter clear error: " . $e->getMessage());
        }
    }

    /**
     * Retourne le nombre de secondes restantes avant levée du blocage.
     * 
     * @param string $action
     * @param int $decaySeconds
     * @return int
     */
    public static function getRemainingSeconds(string $action, int $decaySeconds = 900): int {
        $ip = self::getClientIp();
        $db = DB::getInstance();

        try {
            $stmt = $db->prepare("
                SELECT first_attempt_at 
                FROM rate_limits 
                WHERE action = :action AND ip_address = :ip
                LIMIT 1
            ");
            $stmt->execute(['action' => $action, 'ip' => $ip]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($record) {
                $elapsed = time() - strtotime($record['first_attempt_at']);
                $remaining = $decaySeconds - $elapsed;
                return max(0, $remaining);
            }
        } catch (\Throwable $e) {
            error_log("RateLimiter getRemainingSeconds error: " . $e->getMessage());
        }

        return 0;
    }
}

