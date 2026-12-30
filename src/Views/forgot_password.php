<div class="auth">
    <?php include __DIR__ . '/partials/auth_art.php'; ?>
    <div class="auth-form">
        <h1>Mot de passe oublié</h1>
        <p class="subtitle">Saisissez votre adresse email pour recevoir un lien de réinitialisation sécurisé.</p>
        
        <!-- Boîte d'alerte pour les messages -->
        <div id="forgot-alert" class="alert hidden"></div>

        <form id="forgot-form" action="index.php?route=forgot-password" method="POST">
            <div class="form-group">
                <label for="email">Adresse Email de votre compte</label>
                <div class="input-wrapper">
                    <input type="email" id="email" name="email" required placeholder="ex: contact@aser.org" autocomplete="email">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="forgot-submit">
                <span>Envoyer le lien de réinitialisation</span>
            </button>
        </form>

        <div>
            <a href="index.php?route=login">
                Retour à la connexion
            </a>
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
        submitBtn.innerHTML = 'Envoi en cours...';

        const formData = new FormData(form);

        fetch(form.action, {
            method: "POST",
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alertBox.className = "alert alert-success";
                alertBox.innerHTML = '' + data.message;
                form.reset();
                submitBtn.style.display = "none";
            } else {
                alertBox.className = "alert alert-danger";
                alertBox.innerHTML = '' + (data.message || "Une erreur est survenue.");
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>Envoyer le lien de réinitialisation</span>';
            }
        })
        .catch(err => {
            console.error(err);
            alertBox.className = "alert alert-danger";
            alertBox.innerHTML = 'Une erreur réseau est survenue. Veuillez réessayer.';
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Envoyer le lien de réinitialisation</span>';
        });
    });
});
</script>

