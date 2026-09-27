<div class="login-container">
    <div class="login-card-split">
        <!-- Colonne de Gauche : Panneau Visuel -->
        <div class="login-visual-panel">
            <div class="visual-content">
                <h1>BIENVENUE</h1>
                <h2>ASERTask</h2>
                <p>Accédez à l'espace de gestion d'événements et de tâches de votre association.</p>
            </div>
            <div class="visual-spheres">
                <div class="sphere sphere-1"></div>
                <div class="sphere sphere-2"></div>
                <div class="sphere sphere-3"></div>
            </div>
        </div>

        <!-- Colonne de Droite : Formulaire de connexion -->
        <div class="login-form-panel">
            <h2>Connexion</h2>
            <p class="subtitle">Accédez à l'espace de gestion de votre association.</p>
            
            <!-- Boîte d'alerte pour les messages d'erreur -->
            <div id="login-alert" class="alert alert-danger hidden"></div>

            <form id="login-form" action="index.php?route=login" method="POST">
                <div class="form-group">
                    <label for="email">Adresse Email</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email" required placeholder="ex: admin@association.org">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-lock input-icon"></i>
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
                    <a href="index.php?route=forgot-password" class="forgot-pass-link">Mot de passe oublié ?</a>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="login-submit">
                    <span>Se connecter</span>
                    <i class="fa-solid fa-right-to-bracket"></i>
                </button>
            </form>

            <!-- Accès au Point de Vente -->
            <div class="pos-access-section" style="margin-top: 2rem; border-top: 1px solid var(--border); padding-top: 1.5rem; text-align: center;">
                <p class="demo-title" style="margin-bottom: 1rem; color: var(--text-muted);">
                    <i class="fa-solid fa-cash-register"></i> Application Vente
                </p>
                <a href="index.php?route=pos" class="btn btn-block" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; padding: 12px; font-weight: 600; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3); display: flex; justify-content: center; align-items: center; gap: 10px;">
                    <span>Accéder au Point de Vente (POS)</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>


            <!-- Décoration sphère en bas à droite -->
            <div class="decor-circle"></div>
        </div>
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
