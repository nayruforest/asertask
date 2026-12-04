<?php
/**
 * Point d'entrée unique de l'application (Front Controller) - Déploiement à la racine httpdocs.
 */

// Définir la constante d'accès sécurisé pour les fichiers de config
define('SECURE_ACCESS', true);

// 1. Chargement de la configuration
require_once __DIR__ . '/config/config.php';

// -----------------------------------------------------------------------------
// EN-TÊTES HTTP DE SÉCURITÉ GLOBAUX
// -----------------------------------------------------------------------------
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), camera=(), microphone=()');

// Détection HTTPS pour l'en-tête HSTS (protection contre le downgrade SSL)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// 2. Autoloader PSR-4 simplifié pour le namespace Src\
spl_autoload_register(function ($class) {
    $prefix = 'Src\\';
    $base_dir = __DIR__ . '/src/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

use Src\Controllers\AuthController;
use Src\Controllers\EventController;
use Src\Controllers\TaskController;
use Src\Controllers\UserController;
use Src\Models\User;

// Démarrer la session
AuthController::startSession();

// 3. Routage simple
$route = $_GET['route'] ?? 'dashboard';
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Empêcher l'accès aux pages internes si non connecté
// Seules la connexion et la réinitialisation de mot de passe sont publiques
$publicRoutes = ['login', 'forgot-password', 'reset-password'];
if (!in_array($route, $publicRoutes) && !AuthController::isLoggedIn()) {
    header('Location: index.php?route=login');
    exit;
}

// Forcer le changement de mot de passe à la première connexion
if (AuthController::isLoggedIn() && ($_SESSION['must_change_password'] ?? false)) {
    if (!in_array($route, ['change-password', 'logout'])) {
        header('Location: index.php?route=change-password');
        exit;
    }
}


// Routes de l'application
switch ($route) {
    case 'login':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $auth = new AuthController();
                $result = $auth->login($_POST['email'] ?? '', $_POST['password'] ?? '');
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur login: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur de connexion est survenue.']);
            }
            exit;
        } else {
            // Si déjà connecté, redirection vers le dashboard
            if (AuthController::isLoggedIn()) {
                header('Location: index.php?route=dashboard');
                exit;
            }
            // Rendu de la vue de connexion
            includeView('login');
        }
        break;

    case 'forgot-password':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $auth = new AuthController();
                $result = $auth->forgotPassword($_POST['email'] ?? '');
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur forgot-password: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur est survenue lors de la demande.']);
            }
            exit;
        } else {
            if (AuthController::isLoggedIn()) {
                header('Location: index.php?route=dashboard');
                exit;
            }
            includeView('forgot_password');
        }
        break;

    case 'reset-password':
        $token = $_GET['token'] ?? $_POST['token'] ?? '';
        $auth = new AuthController();

        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $password = $_POST['new_password'] ?? '';
                $confirm = $_POST['confirm_password'] ?? '';
                $result = $auth->resetPassword($token, $password, $confirm);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur reset-password: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur est survenue lors de la réinitialisation.']);
            }
            exit;
        } else {
            if (AuthController::isLoggedIn()) {
                header('Location: index.php?route=dashboard');
                exit;
            }
            $resetRecord = $auth->verifyResetToken($token);
            includeView('reset_password', [
                'token' => $token,
                'isValid' => ($resetRecord !== null),
                'email' => $resetRecord['email'] ?? ''
            ]);
        }
        break;


    case 'change-password':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $controller = new UserController();
                $result = $controller->changePassword($_POST);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur change-password: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur est survenue lors du changement de mot de passe.']);
            }
            exit;
        } else {
            includeView('change_password');
        }
        break;

    case 'logout':
        $auth = new AuthController();
        $auth->logout();
        header('Location: index.php?route=login');
        exit;


    case 'event-create':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $controller = new EventController();
                $result = $controller->create($_POST);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur event-create: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'event-delete':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $controller = new EventController();
                $result = $controller->delete($_POST);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur event-delete: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;


    case 'user-create':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $controller = new UserController();
                $result = $controller->create($_POST);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur user-create: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'user-delete':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $controller = new UserController();
                $result = $controller->delete($_POST);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur user-delete: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'user-update-pole':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $controller = new UserController();
                $result = $controller->updatePole($_POST);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur user-update-pole: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;


    case 'task-create':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $controller = new TaskController();
                $result = $controller->create($_POST, $_FILES['attachment'] ?? null);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur task-create: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'task-update-status':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $controller = new TaskController();
                $result = $controller->updateTaskStatus($_POST);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur task-update-status: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'task-update':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $controller = new TaskController();
                $result = $controller->update($_POST, $_FILES['attachment'] ?? null);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur task-update: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'task-delete':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                $controller = new TaskController();
                $result = $controller->delete($_POST);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur task-delete: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'pos':
        $controller = new Src\Controllers\PosController();
        $controller->index();
        break;

    case 'api-pos-checkout':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                if (!AuthController::isLoggedIn()) {
                    echo json_encode(['success' => false, 'message' => 'Authentification requise.']);
                    exit;
                }

                $json = file_get_contents('php://input');
                $data = json_decode($json, true) ?: $_POST;

                // Validation CSRF
                $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null);
                if (!AuthController::validateCSRF($csrfToken)) {
                    header('HTTP/1.1 400 Bad Request');
                    echo json_encode(['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.']);
                    exit;
                }
                
                $controller = new Src\Controllers\PosController();
                $result = $controller->checkout($data);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur api-pos-checkout: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'api-pos-update-sale':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                if (!AuthController::isLoggedIn()) {
                    echo json_encode(['success' => false, 'message' => 'Authentification requise.']);
                    exit;
                }

                $json = file_get_contents('php://input');
                $data = json_decode($json, true) ?: $_POST;

                // Validation CSRF
                $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null);
                if (!AuthController::validateCSRF($csrfToken)) {
                    header('HTTP/1.1 400 Bad Request');
                    echo json_encode(['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.']);
                    exit;
                }

                $controller = new Src\Controllers\PosController();
                $result = $controller->updateSale($data);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur api-pos-update-sale: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'api-pos-sale-details':
        if ($requestMethod === 'GET') {
            header('Content-Type: application/json');
            try {
                if (!AuthController::isLoggedIn()) {
                    echo json_encode(['success' => false, 'message' => 'Authentification requise.']);
                    exit;
                }

                $saleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
                $controller = new Src\Controllers\PosController();
                $result = $controller->getSaleDetails($saleId);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur api-pos-sale-details: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'api-pos-data':
    case 'api-pos-sales':
        if ($requestMethod === 'GET') {
            header('Content-Type: application/json');
            try {
                if (!AuthController::isLoggedIn()) {
                    echo json_encode(['success' => false, 'message' => 'Authentification requise.']);
                    exit;
                }

                $controller = new Src\Controllers\PosController();
                $period = $_GET['period'] ?? 'all';
                $paymentMethod = $_GET['payment_method'] ?? 'all';
                $result = $controller->getSalesData($period, $paymentMethod);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur api-pos-data: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'api-pos-update-stock':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                if (!AuthController::isLoggedIn() || (!AuthController::requireRole(1) && ($_SESSION['user_pole_id'] ?? 0) !== 1)) {
                    echo json_encode(['success' => false, 'message' => 'Accès refusé.']);
                    exit;
                }
                
                $json = file_get_contents('php://input');
                $data = json_decode($json, true) ?: $_POST;

                // Validation CSRF
                $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null);
                if (!AuthController::validateCSRF($csrfToken)) {
                    header('HTTP/1.1 400 Bad Request');
                    echo json_encode(['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.']);
                    exit;
                }

                $controller = new Src\Controllers\PosController();
                $result = $controller->updateStock($data);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur api-pos-update-stock: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'api-pos-batch-update-stock':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                if (!AuthController::isLoggedIn() || (!AuthController::requireRole(1) && ($_SESSION['user_pole_id'] ?? 0) !== 1)) {
                    echo json_encode(['success' => false, 'message' => 'Accès refusé.']);
                    exit;
                }
                
                $json = file_get_contents('php://input');
                $data = json_decode($json, true) ?: $_POST;

                // Validation CSRF
                $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null);
                if (!AuthController::validateCSRF($csrfToken)) {
                    header('HTTP/1.1 400 Bad Request');
                    echo json_encode(['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.']);
                    exit;
                }

                $controller = new Src\Controllers\PosController();
                $result = $controller->batchUpdateStock($data);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur api-pos-batch-update-stock: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;


    case 'api-pos-create-product':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                if (!AuthController::isLoggedIn() || !AuthController::requireRole(1)) {
                    echo json_encode(['success' => false, 'message' => 'Accès refusé. Réservé aux Administrateurs.']);
                    exit;
                }
                
                $json = file_get_contents('php://input');
                $data = json_decode($json, true) ?: $_POST;

                // Validation CSRF
                $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null);
                if (!AuthController::validateCSRF($csrfToken)) {
                    header('HTTP/1.1 400 Bad Request');
                    echo json_encode(['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.']);
                    exit;
                }

                $controller = new Src\Controllers\PosController();
                $result = $controller->createProduct($data);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur api-pos-create-product: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'api-pos-delete-product':
        if ($requestMethod === 'POST') {
            header('Content-Type: application/json');
            try {
                if (!AuthController::isLoggedIn() || !AuthController::requireRole(1)) {
                    echo json_encode(['success' => false, 'message' => 'Accès refusé. Réservé aux Administrateurs.']);
                    exit;
                }
                
                $json = file_get_contents('php://input');
                $data = json_decode($json, true) ?: $_POST;

                // Validation CSRF
                $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null);
                if (!AuthController::validateCSRF($csrfToken)) {
                    header('HTTP/1.1 400 Bad Request');
                    echo json_encode(['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.']);
                    exit;
                }

                $controller = new Src\Controllers\PosController();
                $result = $controller->deleteProduct($data);
                echo json_encode($result);
            } catch (\Throwable $e) {
                error_log("Erreur api-pos-delete-product: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Une erreur interne est survenue.']);
            }
            exit;
        }
        break;

    case 'pos-stock':
        if (!AuthController::isLoggedIn() || (!AuthController::requireRole(1) && ($_SESSION['user_pole_id'] ?? 0) !== 1)) {
            header('Location: index.php?route=pos');
            exit;
        }
        $controller = new Src\Controllers\PosController();
        $controller->stock();
        break;

    case 'pos-export':
        if (!AuthController::isLoggedIn() || !AuthController::requireRole(1)) {
            header('HTTP/1.1 403 Forbidden');
            echo "Accès refusé. Réservé aux Administrateurs et Développeurs.";
            exit;
        }
        if ($requestMethod === 'GET') {
            $controller = new Src\Controllers\PosController();
            $controller->export($_GET['period'] ?? 'all', $_GET['payment_method'] ?? 'all');
            exit;
        }
        break;

    case 'pos-report':
        if (!AuthController::isLoggedIn()) {
            header('Location: index.php?route=login');
            exit;
        }
        $controller = new Src\Controllers\PosController();
        $periodType = $_GET['period_type'] ?? 'daily';
        $date = $_GET['date'] ?? date('Y-m-d');
        $week = $_GET['week'] ?? date('o-\WW');
        $month = $_GET['month'] ?? date('Y-m');
        $controller->inventoryReport($periodType, $date, $week, $month);
        break;

    case 'pos-report-export':
        if (!AuthController::isLoggedIn()) {
            header('HTTP/1.1 403 Forbidden');
            echo "Accès refusé.";
            exit;
        }
        $controller = new Src\Controllers\PosController();
        $periodType = $_GET['period_type'] ?? 'daily';
        $date = $_GET['date'] ?? date('Y-m-d');
        $week = $_GET['week'] ?? date('o-\WW');
        $month = $_GET['month'] ?? date('Y-m');
        $controller->exportInventoryReport($periodType, $date, $week, $month);
        break;

    case 'dashboard':
    default:
        // Chargement des données nécessaires pour le dashboard
        $eventController = new EventController();
        $events = $eventController->listEvents();
        
        $selectedEventId = isset($_GET['event_id']) ? (int)$_GET['event_id'] : ($events[0]['id'] ?? 0);
        $selectedEvent = null;
        $tasksTree = [];
        
        if ($selectedEventId > 0) {
            foreach ($events as $e) {
                if ((int)$e['id'] === $selectedEventId) {
                    $selectedEvent = $e;
                    break;
                }
            }
            if ($selectedEvent) {
                $tasksTree = Src\Models\Task::getTreeByEvent($selectedEventId);
            } else {
                $selectedEventId = 0;
            }
        }

        $allUsers = User::getAll();
        $allPoles = Src\Models\Pole::getAll();
        
        // Rendu de la vue principale
        includeView('dashboard', [
            'events' => $events,
            'selectedEvent' => $selectedEvent,
            'tasksTree' => $tasksTree,
            'allUsers' => $allUsers,
            'allPoles' => $allPoles
        ]);
        break;
}

/**
 * Helper de rendu des templates HTML.
 */
function includeView(string $viewName, array $data = []): void {
    // Rend les variables accessibles dans le fichier inclus
    extract($data);
    
    // Titre de la page dynamique
    $pageTitle = 'Gestion d\'Événements ASER';
    if ($viewName === 'login') {
        $pageTitle = 'Connexion - ASERTask';
    } elseif ($viewName === 'forgot_password') {
        $pageTitle = 'Mot de passe oublié - ASERTask';
    } elseif ($viewName === 'reset_password') {
        $pageTitle = 'Réinitialisation de mot de passe - ASERTask';
    } elseif ($viewName === 'pos_inventory_report') {
        $pageTitle = 'Rapport d\'Inventaire - ASER POS';
    }
    
    // Chemin vers les fichiers de template
    include __DIR__ . '/src/Views/layout.php';
}
