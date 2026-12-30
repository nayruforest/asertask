<div class="auth">
    <?php include __DIR__ . '/partials/auth_art.php'; ?>
    <div class="auth-form">
        <h1>Nouveau mot de passe</h1>
        <p class="subtitle">Définissez un mot de passe sécurisé d'au moins 6 caractères.</p>
        
        <!-- Boîte d'alerte pour les messages d'erreur -->
        <div id="change-password-alert" class="alert alert-danger hidden"></div>

        <form id="change-password-form" action="index.php?route=change-password" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            
            <div class="form-group">
                <label for="new_password">Nouveau mot de passe</label>
                <div class="input-wrapper">
                    <input type="password" id="new_password" name="new_password" required placeholder="Nouveau mot de passe (min 6 car.)">
                </div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirmation du mot de passe</label>
                <div class="input-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirmez votre mot de passe">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="change-password-submit">
                <span>Changer le mot de passe</span>
            </button>
        </form>

        <div>
            <a href="index.php?route=logout">Se déconnecter</a>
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
        submitBtn.innerHTML = 'Mise à jour...';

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
                submitBtn.innerHTML = '<span>Changer le mot de passe</span>';
            }
        })
        .catch(err => {
            console.error(err);
            alertBox.innerText = "Une erreur de communication est survenue.";
            alertBox.classList.remove("hidden");
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Changer le mot de passe</span>';
        });
    });
});
</script>
