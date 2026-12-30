/**
 * ASERTASK - COMPOSANTS D'INTERFACE PARTAGÉS
 * Toasts de notification et dialogue de confirmation, en remplacement des
 * alert() / confirm() natifs du navigateur.
 *
 *   showAppToast("Compte créé avec succès !", "success");
 *   flashToast("Tâche supprimée.", "success");   // affiché après un rechargement
 *   if (!(await confirmDialog({ message: "Supprimer ?", danger: true }))) return;
 */
(function () {
    "use strict";

    const FLASH_KEY = "asertask:flash-toasts";
    const TYPES = ["success", "error", "warning", "info"];

    function getToastStack() {
        let stack = document.getElementById("app-toast-stack");
        if (!stack) {
            stack = document.createElement("div");
            stack.id = "app-toast-stack";
            stack.className = "app-toast-stack";
            stack.setAttribute("aria-live", "polite");
            document.body.appendChild(stack);
        }
        return stack;
    }

    function dismissToast(toast) {
        if (!toast.isConnected || toast.classList.contains("is-leaving")) return;
        toast.classList.add("is-leaving");
        toast.addEventListener("animationend", () => toast.remove(), { once: true });
        // Filet de sécurité si l'animation est désactivée
        setTimeout(() => toast.remove(), 400);
    }

    /**
     * Affiche une notification non bloquante.
     * @param {string} message
     * @param {"success"|"error"|"warning"|"info"} [type="info"]
     * @param {{duration?: number}} [options] durée en ms (0 = jusqu'à fermeture)
     */
    function showAppToast(message, type = "info", options = {}) {
        if (!TYPES.includes(type)) type = "info";
        const duration = options.duration ?? (type === "error" ? 6000 : 4000);

        const toast = document.createElement("div");
        toast.className = `app-toast app-toast-${type}`;
        toast.setAttribute("role", type === "error" ? "alert" : "status");

        const text = document.createElement("div");
        text.className = "app-toast-message";
        text.textContent = message;

        const close = document.createElement("button");
        close.type = "button";
        close.className = "app-toast-close";
        close.setAttribute("aria-label", "Fermer la notification");
        close.textContent = "×";
        close.addEventListener("click", () => dismissToast(toast));

        toast.append(text, close);
        getToastStack().appendChild(toast);

        if (duration > 0) {
            let timer = setTimeout(() => dismissToast(toast), duration);
            // Pause au survol pour laisser le temps de lire
            toast.addEventListener("mouseenter", () => clearTimeout(timer));
            toast.addEventListener("mouseleave", () => {
                timer = setTimeout(() => dismissToast(toast), 2000);
            });
        }
        return toast;
    }

    /**
     * Mémorise un toast à afficher au prochain chargement de page
     * (utile juste avant un window.location.reload() ou une redirection).
     */
    function flashToast(message, type = "info") {
        try {
            const queue = JSON.parse(sessionStorage.getItem(FLASH_KEY) || "[]");
            queue.push({ message, type });
            sessionStorage.setItem(FLASH_KEY, JSON.stringify(queue));
        } catch (e) {
            // sessionStorage indisponible : on affiche tout de suite
            showAppToast(message, type);
        }
    }

    function showFlashToasts() {
        let queue = [];
        try {
            queue = JSON.parse(sessionStorage.getItem(FLASH_KEY) || "[]");
            sessionStorage.removeItem(FLASH_KEY);
        } catch (e) {
            return;
        }
        queue.forEach(t => showAppToast(t.message, t.type));
    }

    /**
     * Dialogue de confirmation au style de l'application.
     * @param {{title?: string, message: string, confirmLabel?: string,
     *          cancelLabel?: string, danger?: boolean}} options
     * @returns {Promise<boolean>} true si l'utilisateur confirme
     */
    function confirmDialog(options) {
        const opts = typeof options === "string" ? { message: options } : (options || {});
        const danger = !!opts.danger;
        const previousFocus = document.activeElement;

        return new Promise(resolve => {
            const overlay = document.createElement("div");
            overlay.className = "app-dialog-overlay";

            const card = document.createElement("div");
            card.className = "app-dialog" + (danger ? " app-dialog-danger" : "");
            card.setAttribute("role", "alertdialog");
            card.setAttribute("aria-modal", "true");
            card.setAttribute("aria-labelledby", "app-dialog-title");
            card.setAttribute("aria-describedby", "app-dialog-message");

            const title = document.createElement("h3");
            title.id = "app-dialog-title";
            title.className = "app-dialog-title";
            title.textContent = opts.title || (danger ? "Confirmer la suppression" : "Confirmation");

            const message = document.createElement("p");
            message.id = "app-dialog-message";
            message.className = "app-dialog-message";
            message.textContent = opts.message || "";

            const actions = document.createElement("div");
            actions.className = "app-dialog-actions";

            const cancelBtn = document.createElement("button");
            cancelBtn.type = "button";
            cancelBtn.className = "btn btn-secondary";
            cancelBtn.textContent = opts.cancelLabel || "Annuler";

            const confirmBtn = document.createElement("button");
            confirmBtn.type = "button";
            confirmBtn.className = "btn " + (danger ? "btn-danger-solid" : "btn-primary");
            confirmBtn.textContent = opts.confirmLabel || (danger ? "Supprimer" : "Confirmer");

            actions.append(cancelBtn, confirmBtn);
            card.append(title, message, actions);
            overlay.appendChild(card);
            document.body.appendChild(overlay);

            function close(result) {
                document.removeEventListener("keydown", onKey, true);
                overlay.classList.add("is-leaving");
                setTimeout(() => overlay.remove(), 180);
                if (previousFocus && typeof previousFocus.focus === "function") {
                    previousFocus.focus();
                }
                resolve(result);
            }

            function onKey(e) {
                if (e.key === "Escape") {
                    e.preventDefault();
                    e.stopPropagation();
                    close(false);
                } else if (e.key === "Tab") {
                    // Garder le focus dans le dialogue
                    const focusables = [cancelBtn, confirmBtn];
                    const idx = focusables.indexOf(document.activeElement);
                    e.preventDefault();
                    const next = e.shiftKey ? idx - 1 : idx + 1;
                    focusables[(next + focusables.length) % focusables.length].focus();
                }
            }

            cancelBtn.addEventListener("click", () => close(false));
            confirmBtn.addEventListener("click", () => close(true));
            overlay.addEventListener("mousedown", e => {
                if (e.target === overlay) close(false);
            });
            document.addEventListener("keydown", onKey, true);

            // Pour une action destructive, le focus par défaut va sur « Annuler »
            (danger ? cancelBtn : confirmBtn).focus();
        });
    }

    /**
     * Bascule entre clair et sombre et mémorise le choix sur cet appareil.
     */
    function toggleTheme() {
        const root = document.documentElement;
        const current = root.dataset.theme
            || (window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light");
        const next = current === "dark" ? "light" : "dark";
        root.dataset.theme = next;
        try {
            localStorage.setItem("asertask:theme", next);
        } catch (e) {
            // Stockage indisponible : le choix vaut pour cette page seulement
        }
    }

    window.toggleTheme = toggleTheme;
    window.showAppToast = showAppToast;
    window.flashToast = flashToast;
    window.confirmDialog = confirmDialog;

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", showFlashToasts);
    } else {
        showFlashToasts();
    }
})();
