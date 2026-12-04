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
                <p>Réinitialisez facilement l'accès à votre espace de gestion d'association.</p>
            </div>
            <div class="visual-spheres">
                <div class="sphere sphere-1"></div>
                <div class="sphere sphere-2"></div>
                <div class="sphere sphere-3"></div>
            </div>
        </div>

        <!-- Colonne de Droite : Formulaire -->
        <div class="login-form-panel">
            <h2>Mot de passe oublié</h2>
            <p class="subtitle">Saisissez votre adresse email pour recevoir un lien de réinitialisation sécurisé.</p>
            
            <!-- Boîte d'alerte pour les messages -->
            <div id="forgot-alert" class="alert hidden"></div>

            <form id="forgot-form" action="index.php?route=forgot-password" method="POST">
                <div class="form-group">
                    <label for="email">Adresse Email de votre compte</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email" required placeholder="ex: contact@aser.org" autocomplete="email">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="forgot-submit" style="margin-top: 1.5rem;">
                    <span>Envoyer le lien de réinitialisation</span>
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>

            <div style="margin-top: 2rem; text-align: center;">
                <a href="index.php?route=login" class="forgot-pass-link">
                    <i class="fa-solid fa-arrow-left-long"></i> Retour à la connexion
                </a>
            </div>

            <!-- Décoration sphère en bas à droite -->
            <div class="decor-circle"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("forgot-form");
    if (!form) return;

    form.addEventListener("submit", (e) => {
        e.preventDefault();

        const alertBox = document.getElementById("forgot-alert");
        const submitBtn = document.getElementById("forgot-submit");
        alertBox.className = "alert hidden";
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Envoi en cours...';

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
            } else {
                alertBox.className = "alert alert-danger";
                alertBox.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> ' + (data.message || "Une erreur est survenue.");
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>Envoyer le lien de réinitialisation</span> <i class="fa-solid fa-paper-plane"></i>';
            }
        })
        .catch(err => {
            console.error(err);
            alertBox.className = "alert alert-danger";
            alertBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Une erreur réseau est survenue. Veuillez réessayer.';
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Envoyer le lien de réinitialisation</span> <i class="fa-solid fa-paper-plane"></i>';
        });
    });
});
</script>

