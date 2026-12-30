<div class="auth">
    <?php include __DIR__ . '/partials/auth_art.php'; ?>
    <div class="auth-form">
        <h1>Connexion</h1>
        <p class="subtitle">Accédez à l'espace de gestion du bureau.</p>
        
        <!-- Boîte d'alerte pour les messages d'erreur -->
        <div id="login-alert" class="alert alert-danger hidden"></div>

        <form id="login-form" action="index.php?route=login" method="POST">
            <div class="form-group">
                <label for="email">Adresse Email</label>
                <div class="input-wrapper">
                    <input type="email" id="email" name="email" required placeholder="ex: admin@association.org">
                </div>
            </div>
            
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" required placeholder="Votre mot de passe">
                    <button type="button" id="toggle-password" class="password-toggle-btn" title="Afficher/Masquer le mot de passe">
                        Afficher
                    </button>
                </div>
            </div>

            <div class="form-options">
                <label class="remember-me">
                    <input type="checkbox" id="remember" name="remember">
                    <span>Se souvenir de moi</span>
                </label>
                <a href="index.php?route=forgot-password">Mot de passe oublié ?</a>
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="login-submit">
                <span>Se connecter</span>
            </button>
        </form>
    </div>
</div>

<script>
// Gestion de l'affichage/masquage du mot de passe
document.addEventListener("DOMContentLoaded", () => {
    const togglePasswordBtn = document.getElementById('toggle-password');
    const passwordInput = document.getElementById('password');
    
    if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            
            togglePasswordBtn.innerText = isPassword ? 'Masquer' : 'Afficher';
        });
    }
});
</script>
