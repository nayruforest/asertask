<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    
    <!-- Favicon pour l'onglet Chrome et les navigateurs -->
    <link rel="icon" type="image/png" href="css/images.png?v=<?= file_exists(__DIR__ . '/../../css/images.png') ? filemtime(__DIR__ . '/../../css/images.png') : time() ?>">
    <link rel="apple-touch-icon" href="css/images.png?v=<?= file_exists(__DIR__ . '/../../css/images.png') ? filemtime(__DIR__ . '/../../css/images.png') : time() ?>">
    <link rel="shortcut icon" type="image/png" href="css/images.png?v=<?= file_exists(__DIR__ . '/../../css/images.png') ? filemtime(__DIR__ . '/../../css/images.png') : time() ?>">

    <!-- Polices Google : Newsreader (titres) et Instrument Sans (texte) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,400..600;1,6..72,400&display=swap" rel="stylesheet">
    
    <!-- Thème choisi par l'utilisateur, appliqué avant l'affichage pour éviter un flash -->
    <script>
        try {
            const savedTheme = localStorage.getItem("asertask:theme");
            if (savedTheme === "light" || savedTheme === "dark") document.documentElement.dataset.theme = savedTheme;
        } catch (e) { /* stockage indisponible : on suit le système */ }
    </script>

    <!-- Design tokens partagés (couleurs, typographie, espacements, rayons, ombres) -->
    <link rel="stylesheet" href="css/tokens.css?v=<?= file_exists(__DIR__ . '/../../css/tokens.css') ? filemtime(__DIR__ . '/../../css/tokens.css') : time() ?>">

    <!-- Feuille de style principale -->
    <link rel="stylesheet" href="css/style.css?v=<?= file_exists(__DIR__ . '/../../css/style.css') ? filemtime(__DIR__ . '/../../css/style.css') : time() ?>">

    <!-- Toasts et dialogues de confirmation partagés (avant les scripts des vues) -->
    <script src="js/ui.js?v=<?= file_exists(__DIR__ . '/../../js/ui.js') ? filemtime(__DIR__ . '/../../js/ui.js') : time() ?>"></script>
</head>
<body class="<?= in_array($viewName, ['login', 'change_password', 'forgot_password', 'reset_password']) ? 'login-page' : ($viewName === 'pos_inventory_report' ? 'pos-report-page' : (in_array($viewName, ['pos', 'pos_stock']) ? 'pos-page' : 'dashboard-page')) ?>">

    <?php include __DIR__ . '/partials/gyro_sprite.php'; ?>

    <!-- Barre de navigation -->
    <?php if (Src\Controllers\AuthController::isLoggedIn() && !in_array($viewName, ['change_password', 'forgot_password', 'reset_password'])): ?>
    <?php
        $navLinks = ['dashboard' => ['dashboard', 'Événements'], 'pos' => ['pos', 'Caisse']];
        // Même règle d'accès que la route pos-stock : administrateurs et pôle Logistique
        if ($_SESSION['user_role_id'] <= 1 || ($_SESSION['user_pole_id'] ?? 0) === 1) {
            $navLinks['pos_stock'] = ['pos-stock', 'Stocks'];
        }
        $navLinks['pos_inventory_report'] = ['pos-report', 'Rapports'];
    ?>
    <header class="app-header">
        <div class="header-container">
            <a href="index.php?route=dashboard" class="app-logo">
                <svg viewBox="0 0 400 400" aria-hidden="true"><use href="#gyro"/></svg>ASERTask
            </a>
            <nav class="app-nav" aria-label="Navigation principale">
                <?php foreach ($navLinks as $navView => [$navRoute, $navLabel]): ?>
                    <a href="index.php?route=<?= $navRoute ?>" <?= $viewName === $navView ? 'aria-current="page"' : '' ?>><?= $navLabel ?></a>
                <?php endforeach; ?>
                <?php if ($_SESSION['user_role_id'] <= 2 && $viewName === 'dashboard'): ?>
                    <button type="button" onclick="openModal('manage-users-modal')">Comptes</button>
                <?php endif; ?>
            </nav>
            <div class="user-details">
                <?= $_SESSION['user_name'] ?? '' /* déjà échappé à la connexion */ ?>
                <span><?= htmlspecialchars($_SESSION['user_role']) ?></span>
            </div>
            <button type="button" class="theme-toggle" onclick="toggleTheme()" title="Changer de thème" aria-label="Basculer entre le mode clair et le mode sombre">
                <svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="8.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M10 1.8a8.2 8.2 0 0 1 0 16.4z" fill="currentColor"/></svg>
            </button>
            <a href="index.php?route=logout" class="logout-btn">Quitter</a>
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
