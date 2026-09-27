<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    
    <!-- Polices Google : Inter et Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Icônes FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Feuille de style principale -->
    <link rel="stylesheet" href="css/style.css?v=<?= file_exists(__DIR__ . '/../../css/style.css') ? filemtime(__DIR__ . '/../../css/style.css') : time() ?>">
</head>
<body class="<?= in_array($viewName, ['login', 'change_password', 'forgot_password', 'reset_password']) ? 'login-page' : 'dashboard-page' ?>">

    <!-- Barre de Navigation Supérieure -->
    <?php if (Src\Controllers\AuthController::isLoggedIn() && !in_array($viewName, ['change_password', 'forgot_password', 'reset_password'])): ?>
    <header class="app-header">
        <div class="header-container">
            <a href="index.php?route=dashboard" class="app-logo">
                <i class="fa-solid fa-calendar-check logo-icon"></i>
                <span class="logo-text">ASER<span>Task</span></span>
            </a>
            
            <div class="user-profile">
                <?php if (in_array($viewName, ['pos', 'pos_stock'])): ?>
                    <a href="index.php?route=dashboard" class="btn btn-primary btn-sm" style="margin-right: 1.5rem; display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; text-decoration: none;">
                        <i class="fa-solid fa-list-check"></i> <span>Tableau de bord</span>
                    </a>
                <?php else: ?>
                    <a href="index.php?route=pos" class="btn btn-primary btn-sm" style="margin-right: 1.5rem; display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; text-decoration: none;">
                        <i class="fa-solid fa-cart-shopping"></i> <span>Point de Vente</span>
                    </a>
                <?php endif; ?>
                <?php if ($_SESSION['user_role_id'] <= 2 && !in_array($viewName, ['pos', 'pos_stock'])): ?>
                    <button class="btn btn-secondary btn-sm" onclick="openModal('manage-users-modal')" style="margin-right: 1.5rem; display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600;">
                        <i class="fa-solid fa-users-gear"></i> <span>Gérer les comptes</span>
                    </button>
                <?php endif; ?>
                <div class="user-details">
                    <span class="user-name"><?= htmlspecialchars($_SESSION['user_name'] ?? '') ?></span>
                    <!-- Badge du Rôle de l'utilisateur -->
                    <?php 
                        $roleClass = 'badge-volunteer';
                        $roleIcon = 'fa-user';
                        if ($_SESSION['user_role_id'] == 0) {
                            $roleClass = 'badge-dev';
                            $roleIcon = 'fa-code';
                        } elseif ($_SESSION['user_role_id'] == 1) {
                            $roleClass = 'badge-admin';
                            $roleIcon = 'fa-shield-halved';
                        } elseif ($_SESSION['user_role_id'] == 2) {
                            $roleClass = 'badge-resp';
                            $roleIcon = 'fa-user-gear';
                        }
                    ?>
                    <span class="role-badge <?= $roleClass ?>">
                        <i class="fa-solid <?= $roleIcon ?>"></i>
                        <?= htmlspecialchars($_SESSION['user_role']) ?>
                    </span>
                </div>
                <a href="index.php?route=logout" class="logout-btn" title="Se déconnecter">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </header>
    <?php endif; ?>

    <!-- Contenu Principal -->
    <main class="main-content">
        <?php include __DIR__ . '/' . $viewName . '.php'; ?>
    </main>

    <!-- Script JS Global -->
    <script src="js/app.js?v=<?= file_exists(__DIR__ . '/../../js/app.js') ? filemtime(__DIR__ . '/../../js/app.js') : time() ?>"></script>
</body>
</html>
