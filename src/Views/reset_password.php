<div class="login-container">
    <div class="login-card-split">
        <!-- Colonne de Gauche : Panneau Visuel -->
        <div class="login-visual-panel">
            <div class="visual-content">
                <div class="login-brand-header">
                    <img src="css/images.png?v=<?= file_exists(__DIR__ . '/../../css/images.png') ? filemtime(__DIR__ . '/../../css/images.png') : time() ?>" alt="Logo ASER" class="login-brand-logo">
                </div>
                <h1>SÉCURITÉ</h1>
                <h2>ASERTask</h2>
                <p>Définissez un nouveau mot de passe sécurisé pour votre compte.</p>
            </div>
            <div class="visual-spheres">
                <div class="sphere sphere-1"></div>
                <div class="sphere sphere-2"></div>
                <div class="sphere sphere-3"></div>
            </div>
        </div>

        <!-- Colonne de Droite : Formulaire -->
        <div class="login-form-panel">
            <?php if (!$isValid): ?>
                <!-- Cas où le lien est invalide ou a expiré -->
                <h2>Lien expiré ou invalide</h2>
                <p class="subtitle">Ce lien de réinitialisation n'est plus valide ou a déjà été utilisé.</p>

                <div class="alert alert-danger" style="margin-top: 1.5rem;">
                    <i class="fa-solid fa-triangle-exclamation"></i> Pour des raisons de sécurité, les liens de réinitialisation expirent après 1 heure.
                </div>

                <div style="margin-top: 2rem; display: flex; flex-direction: column; gap: 1rem;">
                    <a href="index.php?route=forgot-password" class="btn btn-primary btn-block" style="display: flex; justify-content: center; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-rotate-right"></i>
                        <span>Demander un nouveau lien</span>
                    </a>
                    <a href="index.php?route=login" class="forgot-pass-link" style="text-align: center;">
                        <i class="fa-solid fa-arrow-left-long"></i> Retour à la connexion
                    </a>
                </div>
            <?php else: ?>
                <!-- Formulaire de saisie du nouveau mot de passe -->
                <h2>Nouveau mot de passe</h2>
                <p class="subtitle">Choisissez un mot de passe robuste d'au moins 6 caractères.</p>
                
                <!-- Boîte d'alerte pour les messages -->
                <div id="reset-alert" class="alert hidden"></div>

                <form id="reset-form" action="index.php?route=reset-password" method="POST">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="form-group">
                        <label for="new_password">Nouveau mot de passe</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" id="new_password" name="new_password" required placeholder="Minimum 6 caractères" minlength="6" autocomplete="new-password">
                            <button type="button" class="password-toggle-btn" onclick="toggleVisibility('new_password', this)">Afficher</button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirmer le mot de passe</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-lock-open input-icon"></i>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirmez votre mot de passe" minlength="6" autocomplete="new-password">
                            <button type="button" class="password-toggle-btn" onclick="toggleVisibility('confirm_password', this)">Afficher</button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" id="reset-submit" style="margin-top: 1.5rem;">
                        <span>Enregistrer le mot de passe</span>
                        <i class="fa-solid fa-check"></i>
                    </button>
                </form>

                <div style="margin-top: 2rem; text-align: center;">
                    <a href="index.php?route=login" class="forgot-pass-link">
                        <i class="fa-solid fa-arrow-left-long"></i> Retour à la connexion
                    </a>
                </div>
            <?php endif; ?>

            <!-- Décoration sphère en bas à droite -->
            <div class="decor-circle"></div>
        </div>
    </div>
</div>

<script>
function toggleVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    btn.innerText = isPassword ? 'Masquer' : 'Afficher';
}

document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("reset-form");
    if (!form) return;

    form.addEventListener("submit", (e) => {
        e.preventDefault();

        const alertBox = document.getElementById("reset-alert");
        const submitBtn = document.getElementById("reset-submit");
        const newPass = document.getElementById("new_password").value;
        const confirmPass = document.getElementById("confirm_password").value;

        alertBox.className = "alert hidden";

        if (newPass.length < 6) {
            alertBox.className = "alert alert-danger";
            alertBox.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> Le mot de passe doit comporter au moins 6 caractères.';
            return;
        }

        if (newPass !== confirmPass) {
            alertBox.className = "alert alert-danger";
            alertBox.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> Les deux mots de passe ne correspondent pas.';
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mise à jour...';

        const formData = new FormData(form);

        fetch(form.action, {
            method: "POST",
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alertBox.className = "alert alert-success";
                alertBox.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + data.message;
                form.reset();
                submitBtn.style.display = "none";
                
                // Redirection automatique vers la page de connexion après 2.5 secondes
                setTimeout(() => {
                    window.location.href = "index.php?route=login";
                }, 2500);
            } else {
                alertBox.className = "alert alert-danger";
                alertBox.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> ' + (data.message || "Une erreur est survenue.");
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>Enregistrer le mot de passe</span> <i class="fa-solid fa-check"></i>';
            }
        })
        .catch(err => {
            console.error(err);
            alertBox.className = "alert alert-danger";
            alertBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Une erreur réseau est survenue.';
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Enregistrer le mot de passe</span> <i class="fa-solid fa-check"></i>';
        });
    });
});
</script>

