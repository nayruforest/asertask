<?php
/**
 * Fichier de configuration globale de l'application.
 * Contient les identifiants de connexion BDD et les clés Google API.
 */

// Sécurité : Empêcher l'inclusion directe si le script n'est pas appelé via l'application
if (!defined('SECURE_ACCESS')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Accès direct interdit.');
}

// Chargement automatique d'un fichier .env à la racine s'il existe
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($envKey, $envVal) = explode('=', $line, 2);
            $envKey = trim($envKey);
            $envVal = trim($envVal, " \t\n\r\0\x0B\"'");
            if (!getenv($envKey)) {
                putenv("{$envKey}={$envVal}");
                $_ENV[$envKey] = $envVal;
                $_SERVER[$envKey] = $envVal;
            }
        }
    }
}

// -----------------------------------------------------------------------------
// CONFIGURATION BASE DE DONNÉES (MySQL)
// -----------------------------------------------------------------------------
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: '');
define('DB_USER', getenv('DB_USER') ?: '');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// -----------------------------------------------------------------------------
// PARAMÈTRES DE SESSION & SÉCURITÉ
// -----------------------------------------------------------------------------
define('SESSION_LIFETIME', 315360000); // Durée de session en secondes (10 ans - persistant jusqu'à déconnexion manuelle)
define('PASSWORD_RESET_LIFETIME', 3600); // Durée de validité du jeton de réinitialisation (1h)

// URL de base de l'application (avec détection automatique du domaine en production)
if (!defined('APP_URL')) {
    $envAppUrl = getenv('APP_URL');
    if (!empty($envAppUrl)) {
        define('APP_URL', rtrim($envAppUrl, '/'));
    } elseif (!empty($_SERVER['HTTP_HOST'])) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on');
        $protocol = $isHttps ? 'https://' : 'http://';
        define('APP_URL', $protocol . $_SERVER['HTTP_HOST']);
    } else {
        define('APP_URL', 'http://localhost:8080');
    }
}

// -----------------------------------------------------------------------------
// CONFIGURATION MESSAGERIE (PLESK / SMTP / PHP MAIL)
// -----------------------------------------------------------------------------
define('MAIL_DRIVER', getenv('MAIL_DRIVER') ?: 'smtp'); // 'smtp' recommandé avec identifiants Plesk, ou 'mail'
define('MAIL_FROM', getenv('MAIL_FROM') ?: '');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: '');

// Paramètres SMTP (utilisés si MAIL_DRIVER = 'smtp' ou si SMTP_PASS est renseigné)
define('SMTP_HOST', getenv('SMTP_HOST') ?: '');
define('SMTP_PORT', (int)(getenv('SMTP_PORT') ?: 587));
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: ''); // Mot de passe de la boîte mail créée dans Plesk
define('SMTP_SECURE', getenv('SMTP_SECURE') ?: 'tls'); // 'tls' (port 587), 'ssl' (port 465), ou '' (port 25)