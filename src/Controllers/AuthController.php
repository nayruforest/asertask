<?php
namespace Src\Controllers;

use Src\Models\User;
use Src\Models\PasswordReset;
use Src\Services\MailService;
use Src\Services\RateLimiter;

class AuthController {
    /**
     * Démarre la session de manière sécurisée.
     */
    public static function startSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            // Configuration de cookies de session sécurisés (protection contre XSS et Session Hijacking)
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            
            // Session persistante jusqu'à déconnexion manuelle (durée de 10 ans)
            ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
            ini_set('session.cookie_lifetime', SESSION_LIFETIME);

            // Répertoire dédié pour éviter que le cron système OS (/etc/cron.d/php ou phpsessionclean)
            // ne purge les fichiers de session prématurément (ex: après 24 min par défaut sur Linux/Debian)
            $sessionsDir = __DIR__ . '/../../sessions';
            if (!is_dir($sessionsDir)) {
                @mkdir($sessionsDir, 0700, true);
            }
            if (is_dir($sessionsDir) && is_writable($sessionsDir)) {
                session_save_path($sessionsDir);
            }

            // Active Secure en HTTPS ou derrière un reverse-proxy HTTPS (Plesk / Nginx)
            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                   || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
                   || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
                   || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
            ini_set('session.cookie_secure', $secure ? 1 : 0);
            
            // Protection CSRF / SameSite : 'Lax' permet de conserver la session lors d'un accès par favori ou lien externe
            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path' => '/',
                'domain' => '',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            session_start();
        }
    }

    /**
     * Connecte l'utilisateur en vérifiant son e-mail et son mot de passe.
     * 
     * @param string $email
     * @param string $password
     * @return array [ 'success' => bool, 'message' => '...' ]
     */
    public function login(string $email, string $password): array {
        self::startSession();

        // 0. Vérification du Rate Limiting (5 tentatives max par tranche de 15 minutes)
        if (!RateLimiter::check('login', 5, 900)) {
            $remaining = RateLimiter::getRemainingSeconds('login', 900);
            $minutes = ceil($remaining / 60);
            return [
                'success' => false,
                'message' => "Trop de tentatives infructueuses. Par mesure de sécurité, veuillez patienter {$minutes} minute(s) avant de réessayer."
            ];
        }

        // 1. Nettoyage de l'email
        $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            RateLimiter::hit('login', 900);
            return ['success' => false, 'message' => 'Adresse email invalide.'];
        }

        // 2. Recherche en base de données
        $user = User::findByEmail($email);
        if (!$user) {
            RateLimiter::hit('login', 900);
            // Message générique pour éviter l'énumération des comptes
            return ['success' => false, 'message' => 'Identifiants incorrects.'];
        }

        // 3. Vérification du mot de passe haché
        if (!password_verify($password, $user['password'])) {
            RateLimiter::hit('login', 900);
            return ['success' => false, 'message' => 'Identifiants incorrects.'];
        }

        // Réinitialiser le compteur de tentatives en cas de succès
        RateLimiter::clear('login');

        // 4. Régénération de l'ID de session (évite les attaques par fixation de session)
        session_regenerate_id(true);

        // 5. Stockage des infos en session
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_name'] = htmlspecialchars($user['name']); // Empêche les attaques XSS si le nom est affiché dans l'interface
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role_name'];
        $_SESSION['user_role_id'] = (int)$user['role_id'];
        $_SESSION['user_pole_id'] = $user['pole_id'] !== null ? (int)$user['pole_id'] : null;
        $_SESSION['must_change_password'] = (bool)($user['must_change_password'] ?? false);
        $_SESSION['last_activity'] = time();

        // Génération du token CSRF
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        return ['success' => true, 'message' => 'Connexion réussie.'];
    }

    /**
     * Déconnecte l'utilisateur et détruit la session.
     */
    public function logout(): void {
        self::startSession();
        
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), 
                '', 
                time() - 42000,
                $params["path"], 
                $params["domain"],
                $params["secure"], 
                $params["httponly"]
            );
        }
        session_destroy();
    }

    /**
     * Vérifie si l'utilisateur est connecté.
     */
    public static function isLoggedIn(): bool {
        self::startSession();
        
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        $_SESSION['last_activity'] = time(); // Met à jour l'activité
        return true;
    }

    /**
     * Vérifie si l'utilisateur connecté a le niveau de rôle minimum requis.
     * Les rôles sont ordonnés par ID :
     * 1. Admin
     * 2. Vice-Président
     * 3. Chargé de mission
     * Donc un chiffre plus bas = plus de privilèges.
     * 
     * @param int $minRoleId ID du rôle minimal requis.
     * @return bool
     */
    public static function requireRole(int $minRoleId): bool {
        if (!self::isLoggedIn()) {
            return false;
        }
        
        // Comme les rôles sont ordonnés (1 Admin, 2 Vice-Président, 3 Chargé de mission), 
        // une valeur inférieure ou égale à $minRoleId a les droits requis.
        return $_SESSION['user_role_id'] <= $minRoleId;
    }

    /**
     * Valide le token CSRF reçu.
     * 
     * @param string|null $token
     * @return bool
     */
    public static function validateCSRF(?string $token): bool {
        self::startSession();
        if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Traite la demande d'envoi du lien de réinitialisation de mot de passe.
     *
     * @param string $email
     * @return array
     */
    public function forgotPassword(string $email): array {
        self::startSession();

        // 0. Vérification du Rate Limiting (3 demandes max par tranche de 15 minutes)
        if (!RateLimiter::check('forgot-password', 3, 900)) {
            $remaining = RateLimiter::getRemainingSeconds('forgot-password', 900);
            $minutes = ceil($remaining / 60);
            return [
                'success' => false,
                'message' => "Trop de demandes de réinitialisation. Veuillez patienter {$minutes} minute(s) avant de renouveler votre demande."
            ];
        }

        $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Veuillez saisir une adresse email valide.'];
        }

        RateLimiter::hit('forgot-password', 900);

        $genericSuccessMessage = 'Si cette adresse email est associée à un compte, un lien de réinitialisation vous a été envoyé. Veuillez vérifier votre boîte de réception ainsi que vos spams.';

        $user = User::findByEmail($email);
        if (!$user) {
            // Sécurité anti-énumération : message générique identique
            return ['success' => true, 'message' => $genericSuccessMessage];
        }

        // 1. Créer le jeton sécurisé
        $rawToken = PasswordReset::createToken($email);

        // 2. Construire l'URL de réinitialisation
        $baseUrl = rtrim(APP_URL, '/');
        $resetLink = $baseUrl . '/index.php?route=reset-password&token=' . urlencode($rawToken);

        // 3. Envoyer l'email via MailService (compatible Plesk & SMTP)
        $mailError = null;
        $sent = MailService::sendPasswordReset($user['email'], $user['name'], $resetLink, $mailError);
        if (!$sent) {
            $msg = 'Une erreur est survenue lors de l\'envoi de l\'email.';
            if (!empty($mailError)) {
                $msg .= ' ' . $mailError;
            }
            return [
                'success' => false,
                'message' => $msg
            ];
        }

        return ['success' => true, 'message' => $genericSuccessMessage];
    }

    /**
     * Vérifie si un jeton de réinitialisation est valide et actif.
     *
     * @param string $token
     * @return array|null
     */
    public function verifyResetToken(string $token): ?array {
        if (empty($token)) {
            return null;
        }
        return PasswordReset::findByToken($token);
    }

    /**
     * Applique le nouveau mot de passe après validation du jeton.
     *
     * @param string $token
     * @param string $newPassword
     * @param string $confirmPassword
     * @return array
     */
    public function resetPassword(string $token, string $newPassword, string $confirmPassword): array {
        self::startSession();

        if (empty($token)) {
            return ['success' => false, 'message' => 'Jeton de réinitialisation manquant.'];
        }

        $resetRecord = PasswordReset::findByToken($token);
        if (!$resetRecord) {
            return [
                'success' => false,
                'message' => 'Ce lien de réinitialisation est invalide ou a expiré. Veuillez refaire une demande.'
            ];
        }

        if (strlen($newPassword) < 6) {
            return ['success' => false, 'message' => 'Le mot de passe doit comporter au moins 6 caractères.'];
        }

        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'message' => 'Les mots de passe ne correspondent pas.'];
        }

        $user = User::findByEmail($resetRecord['email']);
        if (!$user) {
            return ['success' => false, 'message' => 'Utilisateur introuvable.'];
        }

        // 1. Mettre à jour le mot de passe
        $updated = User::updatePassword((int)$user['id'], $newPassword);
        if (!$updated) {
            return ['success' => false, 'message' => 'Erreur lors de la mise à jour du mot de passe.'];
        }

        // 2. Révoquer les jetons pour cet email
        PasswordReset::deleteForEmail($resetRecord['email']);

        return [
            'success' => true,
            'message' => 'Votre mot de passe a été réinitialisé avec succès ! Vous pouvez maintenant vous connecter.'
        ];
    }
}

