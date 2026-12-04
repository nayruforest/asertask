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
                <p>Veuillez changer votre mot de passe temporaire pour votre première connexion.</p>
            </div>
            <div class="visual-spheres">
                <div class="sphere sphere-1"></div>
                <div class="sphere sphere-2"></div>
                <div class="sphere sphere-3"></div>
            </div>
        </div>

        <!-- Colonne de Droite : Formulaire -->
        <div class="login-form-panel">
            <h2>Nouveau mot de passe</h2>
            <p class="subtitle">Définissez un mot de passe sécurisé d'au moins 6 caractères.</p>
            
            <!-- Boîte d'alerte pour les messages d'erreur -->
            <div id="change-password-alert" class="alert alert-danger hidden"></div>

            <form id="change-password-form" action="index.php?route=change-password" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="new_password">Nouveau mot de passe</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input type="password" id="new_password" name="new_password" required placeholder="Nouveau mot de passe (min 6 car.)">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmation du mot de passe</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-lock-open input-icon"></i>
                        <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirmez votre mot de passe">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="change-password-submit" style="margin-top: 1.5rem;">
                    <span>Changer le mot de passe</span>
                    <i class="fa-solid fa-key"></i>
                </button>
            </form>

            <div style="margin-top: 1.5rem; text-align: center;">
                <a href="index.php?route=logout" class="forgot-pass-link"><i class="fa-solid fa-arrow-left-long"></i> Se déconnecter</a>
            </div>

            <!-- Décoration sphère en bas à droite -->
            <div class="decor-circle"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("change-password-form");
    if (!form) return;

    form.addEventListener("submit", (e) => {
        e.preventDefault();

        const alertBox = document.getElementById("change-password-alert");
        const submitBtn = document.getElementById("change-password-submit");
        alertBox.classList.add("hidden");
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
                flashToast("Votre mot de passe a été modifié avec succès !", "success");
                window.location.href = "index.php?route=dashboard";
            } else {
                alertBox.innerText = data.message || "Erreur de mise à jour.";
                alertBox.classList.remove("hidden");
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>Changer le mot de passe</span> <i class="fa-solid fa-key"></i>';
            }
        })
        .catch(err => {
            console.error(err);
            alertBox.innerText = "Une erreur de communication est survenue.";
            alertBox.classList.remove("hidden");
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Changer le mot de passe</span> <i class="fa-solid fa-key"></i>';
        });
    });
});
</script>
