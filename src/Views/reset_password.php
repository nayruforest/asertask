<div class="auth">
    <?php include __DIR__ . '/partials/auth_art.php'; ?>
    <div class="auth-form">
        <?php if (!$isValid): ?>
            <!-- Cas où le lien est invalide ou a expiré -->
            <h1>Lien expiré ou invalide</h1>
            <p class="subtitle">Ce lien de réinitialisation n'est plus valide ou a déjà été utilisé.</p>

            <div class="alert alert-danger">
                Pour des raisons de sécurité, les liens de réinitialisation expirent après 1 heure.
            </div>

            <div>
                <a href="index.php?route=forgot-password" class="btn btn-primary btn-block">
                    <span>Demander un nouveau lien</span>
                </a>
                <a href="index.php?route=login">
                    Retour à la connexion
                </a>
            </div>
        <?php else: ?>
            <!-- Formulaire de saisie du nouveau mot de passe -->
            <h1>Nouveau mot de passe</h1>
            <p class="subtitle">Choisissez un mot de passe robuste d'au moins 6 caractères.</p>
            
            <!-- Boîte d'alerte pour les messages -->
            <div id="reset-alert" class="alert hidden"></div>

            <form id="reset-form" action="index.php?route=reset-password" method="POST">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="new_password">Nouveau mot de passe</label>
                    <div class="input-wrapper">
                        <input type="password" id="new_password" name="new_password" required placeholder="Minimum 6 caractères" minlength="6" autocomplete="new-password">
                        <button type="button" class="password-toggle-btn" onclick="toggleVisibility('new_password', this)">Afficher</button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe</label>
                    <div class="input-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirmez votre mot de passe" minlength="6" autocomplete="new-password">
                        <button type="button" class="password-toggle-btn" onclick="toggleVisibility('confirm_password', this)">Afficher</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="reset-submit">
                    <span>Enregistrer le mot de passe</span>
                </button>
            </form>

            <div>
                <a href="index.php?route=login">
                    Retour à la connexion
                </a>
            </div>
        <?php endif; ?>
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
            alertBox.innerHTML = 'Le mot de passe doit comporter au moins 6 caractères.';
            return;
        }

        if (newPass !== confirmPass) {
            alertBox.className = "alert alert-danger";
            alertBox.innerHTML = 'Les deux mots de passe ne correspondent pas.';
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = 'Mise à jour...';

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
                
                // Redirection automatique vers la page de connexion après 2.5 secondes
                setTimeout(() => {
                    window.location.href = "index.php?route=login";
                }, 2500);
            } else {
                alertBox.className = "alert alert-danger";
                alertBox.innerHTML = '' + (data.message || "Une erreur est survenue.");
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>Enregistrer le mot de passe</span>';
            }
        })
        .catch(err => {
            console.error(err);
            alertBox.className = "alert alert-danger";
            alertBox.innerHTML = 'Une erreur réseau est survenue.';
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Enregistrer le mot de passe</span>';
        });
    });
});
</script>

