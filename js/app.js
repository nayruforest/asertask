/**
 * Logique Frontend pour l'application AserTask.
 * Gère le Drag & Drop, les requêtes asynchrones (AJAX) et les animations d'upload.
 */

document.addEventListener("DOMContentLoaded", () => {
    // Initialisation des différents formulaires s'ils existent sur la page
    initLoginForm();
    initEventForm();
    initTaskForm();
    initUserForm();
});

/* =========================================================================
 * GESTIONNAIRES DES BOÎTES MODALES
 * ========================================================================= */

function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove("hidden");
    }
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.add("hidden");
        // Réinitialise le formulaire associé au modal
        const form = modal.querySelector("form");
        if (form) {
            form.reset();
        }
        // Cache les alertes d'erreur
        const alert = modal.querySelector(".alert");
        if (alert) {
            alert.classList.add("hidden");
        }
        // Masquer le panneau d'upload si présent
        const progress = modal.querySelector(".upload-progress-container");
        if (progress) {
            progress.classList.add("hidden");
        }
    }
}

/**
 * Ouvre le modal de création de tâche en distinguant s'il s'agit d'une tâche
 * principale ou d'une sous-tâche.
 */
function openAddTaskModal(parentId = null, parentTitle = '') {
    if (window.currentUserRole > 2) {
        showAppToast("Vous n'avez pas les autorisations nécessaires pour créer des tâches.", "warning");
        return;
    }

    const modalTitle = document.getElementById("task-modal-title");
    const parentIndicator = document.getElementById("parent-task-indicator");
    const parentNameSpan = document.getElementById("parent-task-name");
    const parentInput = document.getElementById("task_parent_id");
    const form = document.getElementById("task-form");

    // Reset action and task_id for creation
    if (form) {
        form.action = "index.php?route=task-create";
        const idInput = document.getElementById("task_id");
        if (idInput) {
            idInput.value = "";
        }
    }
    const submitBtn = document.getElementById("task-submit-btn");
    if (submitBtn) {
        submitBtn.innerText = "Enregistrer";
    }

    // Reset remarks
    const remarkInput = document.getElementById("task_remark");
    if (remarkInput) {
        remarkInput.value = "";
    }
    const adminRemarkInput = document.getElementById("task_admin_remark");
    if (adminRemarkInput) {
        adminRemarkInput.value = "";
    }

    // Reset poles checkboxes
    const polesCheckboxes = document.querySelectorAll('input[name="poles[]"]');
    polesCheckboxes.forEach(cb => {
        cb.checked = false;
        const label = cb.closest('.pole-checkbox-label');
        if (label) {
            label.classList.remove('selected');
        }
    });

    if (parentId) {
        // C'est une sous-tâche (Niveau 2)
        modalTitle.innerHTML = '<i class="fa-solid fa-level-down-alt"></i> Ajouter une sous-tâche';
        parentIndicator.classList.remove("hidden");
        parentNameSpan.innerText = parentTitle;
        parentInput.value = parentId;
    } else {
        // C'est une tâche principale (Niveau 1)
        modalTitle.innerHTML = '<i class="fa-solid fa-tasks"></i> Ajouter une tâche principale';
        parentIndicator.classList.add("hidden");
        parentInput.value = "";
    }

    openModal("task-modal");
}

function openEditTaskModal(task) {
    if (window.currentUserRole > 2) {
        showAppToast("Vous n'avez pas les autorisations nécessaires pour modifier des tâches.", "warning");
        return;
    }

    const modalTitle = document.getElementById("task-modal-title");
    const parentIndicator = document.getElementById("parent-task-indicator");
    const parentNameSpan = document.getElementById("parent-task-name");
    const parentInput = document.getElementById("task_parent_id");
    const form = document.getElementById("task-form");

    if (!form) return;

    // Change action to update
    form.action = "index.php?route=task-update";

    // Set or create hidden task ID field
    let idInput = document.getElementById("task_id");
    if (!idInput) {
        idInput = document.createElement("input");
        idInput.type = "hidden";
        idInput.id = "task_id";
        idInput.name = "id";
        form.appendChild(idInput);
    }
    idInput.value = task.id;

    // Fill standard fields
    document.getElementById("task_title").value = task.title;
    
    // Safely assign text fields without temporary HTML parsing
    document.getElementById("task_description").value = task.description || '';

    // Fill remarks safely
    const remarkInput = document.getElementById("task_remark");
    if (remarkInput) {
        remarkInput.value = task.remark || '';
    }

    const adminRemarkInput = document.getElementById("task_admin_remark");
    if (adminRemarkInput) {
        adminRemarkInput.value = task.admin_remark || '';
    }

    // Convert SQL datetime "YYYY-MM-DD HH:MM:SS" to "YYYY-MM-DDTHH:MM" for datetime-local
    if (task.due_date) {
        const parts = task.due_date.split(' ');
        if (parts.length === 2) {
            const datePart = parts[0];
            const timePart = parts[1].substring(0, 5); // Keep HH:MM only
            document.getElementById("task_due_date").value = `${datePart}T${timePart}`;
        } else {
            document.getElementById("task_due_date").value = "";
        }
    } else {
        document.getElementById("task_due_date").value = "";
    }

    // Set assignee
    document.getElementById("task_assigned_to").value = task.assigned_to || '';

    // Set poles
    const polesCheckboxes = document.querySelectorAll('input[name="poles[]"]');
    const taskPoles = task.poles || [];
    const taskPoleIds = taskPoles.map(p => parseInt(p.id));
    polesCheckboxes.forEach(cb => {
        const isChecked = taskPoleIds.includes(parseInt(cb.value));
        cb.checked = isChecked;
        const label = cb.closest('.pole-checkbox-label');
        if (label) {
            if (isChecked) {
                label.classList.add('selected');
            } else {
                label.classList.remove('selected');
            }
        }
    });

    // Set parent details if it is a subtask
    if (task.parent_id) {
        modalTitle.innerHTML = '<i class="fa-solid fa-pen-to-square"></i> Modifier la sous-tâche';
        parentIndicator.classList.remove("hidden");
        parentNameSpan.innerText = task.parent_title || "Tâche principale";
        parentInput.value = task.parent_id;
    } else {
        modalTitle.innerHTML = '<i class="fa-solid fa-pen-to-square"></i> Modifier la tâche principale';
        parentIndicator.classList.add("hidden");
        parentInput.value = "";
    }

    // Update submit button text
    const submitBtn = document.getElementById("task-submit-btn");
    if (submitBtn) {
        submitBtn.innerText = "Modifier";
    }

    openModal("task-modal");
}



/* =========================================================================
 * FORMULAIRE DE CONNEXION (AJAX)
 * ========================================================================= */
function initLoginForm() {
    const form = document.getElementById("login-form");
    if (!form) return;

    form.addEventListener("submit", (e) => {
        e.preventDefault();

        const alertBox = document.getElementById("login-alert");
        const submitBtn = document.getElementById("login-submit");
        alertBox.classList.add("hidden");
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Connexion...';

        const formData = new FormData(form);

        fetch(form.action, {
            method: "POST",
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Redirection vers le dashboard
                    window.location.href = "index.php?route=dashboard";
                } else {
                    alertBox.innerText = data.message || "Identifiants invalides.";
                    alertBox.classList.remove("hidden");
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<span>Se connecter</span> <i class="fa-solid fa-right-to-bracket"></i>';
                }
            })
            .catch(err => {
                console.error(err);
                alertBox.innerText = "Une erreur technique est survenue.";
                alertBox.classList.remove("hidden");
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>Se connecter</span> <i class="fa-solid fa-right-to-bracket"></i>';
            });
    });
}

/* =========================================================================
 * FORMULAIRE DE CRÉATION D'ÉVÉNEMENT (AJAX)
 * ========================================================================= */
function initEventForm() {
    const form = document.getElementById("event-form");
    if (!form) return;

    form.addEventListener("submit", (e) => {
        e.preventDefault();

        const alertBox = document.getElementById("event-alert");
        alertBox.classList.add("hidden");

        const formData = new FormData(form);

        fetch(form.action, {
            method: "POST",
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Recharger la page pour voir le nouvel événement
                    window.location.href = "index.php?route=dashboard&event_id=" + data.event_id;
                } else {
                    alertBox.innerText = data.message;
                    alertBox.classList.remove("hidden");
                }
            })
            .catch(err => {
                console.error(err);
                alertBox.innerText = "Erreur de communication avec le serveur.";
                alertBox.classList.remove("hidden");
            });
    });
}

/* =========================================================================
 * FORMULAIRE DE CRÉATION DE TÂCHE AVEC SUIVI DE LA PROGRESSION (AJAX + XHR)
 * ========================================================================= */
function initTaskForm() {
    const form = document.getElementById("task-form");
    if (!form) return;

    form.addEventListener("submit", (e) => {
        e.preventDefault();

        const alertBox = document.getElementById("task-alert");
        const submitBtn = document.getElementById("task-submit-btn");

        alertBox.classList.add("hidden");

        // Validation basique côté client
        const title = document.getElementById("task_title").value.trim();
        const dueDate = document.getElementById("task_due_date").value;
        if (!title || !dueDate) {
            alertBox.innerText = "Veuillez remplir les champs obligatoires.";
            alertBox.classList.remove("hidden");
            return;
        }

        const formData = new FormData(form);
        submitBtn.disabled = true;

        fetch(form.action, {
            method: "POST",
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            submitBtn.disabled = false;
            if (data.success) {
                window.location.reload();
            } else {
                alertBox.innerText = data.message;
                alertBox.classList.remove("hidden");
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            alertBox.innerText = "Erreur de connexion.";
            alertBox.classList.remove("hidden");
            console.error(err);
        });
    });
}



/* =========================================================================
 * MISE À JOUR DU STATUT DES TÂCHES (TOUS RÔLES)
 * ========================================================================= */
function updateTaskStatus(taskId, newStatus) {
    const select = document.getElementById("status-" + taskId);
    const oldClass = select ? select.className : "";

    // Changement instantané des classes CSS pour l'esthétique
    if (select) {
        select.className = "status-select status-" + newStatus;
    }

    // Gestion visuelle du retard
    const taskCard = document.getElementById("task-" + taskId);
    if (taskCard && newStatus === "done") {
        taskCard.classList.remove("task-overdue");
        const overdueBadge = taskCard.querySelector(".badge-overdue-tag");
        if (overdueBadge) overdueBadge.style.display = "none";
    }

    const formData = new FormData();
    formData.append("task_id", taskId);
    formData.append("status", newStatus);
    formData.append("csrf_token", window.csrfToken);

    fetch("index.php?route=task-update-status", {
        method: "POST",
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                if (select) select.className = oldClass;
                flashToast("Erreur : " + data.message, "error");
                // Recharger pour restaurer l'état réel de la base
                window.location.reload();
                return;
            }

            // Si toutes les étapes sont accomplies et que la tâche mère a été complétée automatiquement
            if (data.parent_updated && data.parent_id) {
                const parentSelect = document.getElementById("status-" + data.parent_id);
                if (parentSelect) {
                    parentSelect.value = data.parent_status;
                    parentSelect.className = "status-select status-" + data.parent_status;
                }

                const parentCard = document.getElementById("task-" + data.parent_id);
                if (parentCard) {
                    parentCard.classList.remove("task-overdue");
                    const parentOverdueBadge = parentCard.querySelector(".badge-overdue-tag");
                    if (parentOverdueBadge) parentOverdueBadge.style.display = "none";

                    // Animation d'accomplissement de la tâche mère
                    parentCard.classList.add("task-parent-completed");
                    setTimeout(() => {
                        parentCard.classList.remove("task-parent-completed");
                    }, 2200);
                }
            }

            // Mettre à jour dynamiquement les indicateurs statistiques (KPIs)
            updateDashboardKPIs();
        })
        .catch(err => {
            console.error(err);
            if (select) select.className = oldClass;
            flashToast("Une erreur de communication est survenue.", "error");
            window.location.reload();
        });
}

/**
 * Recalcule dynamiquement les indicateurs clés (Progression, tâches en cours, etc.)
 */
function updateDashboardKPIs() {
    const allSelects = document.querySelectorAll(".tasks-board .status-select");
    if (!allSelects.length) return;

    let total = allSelects.length;
    let done = 0;
    let doing = 0;
    let todo = 0;

    allSelects.forEach(sel => {
        if (sel.value === "done") done++;
        else if (sel.value === "doing") doing++;
        else todo++;
    });

    const rate = total > 0 ? Math.round((done / total) * 100) : 0;

    const rateEl = document.getElementById("kpi-progression-rate");
    const fillEl = document.getElementById("kpi-progress-fill");
    if (rateEl) rateEl.textContent = rate + "%";
    if (fillEl) fillEl.style.width = rate + "%";

    const subEl = document.getElementById("kpi-tasks-sub-counts");
    if (subEl) {
        subEl.textContent = `${doing} en cours, ${todo} à faire`;
    }
}

/**
 * Gère le style actif des labels de cases à cocher des pôles.
 */
function togglePoleLabelSelected(checkbox) {
    const label = checkbox.closest('.pole-checkbox-label');
    if (label) {
        if (checkbox.checked) {
            label.classList.add('selected');
        } else {
            label.classList.remove('selected');
        }
    }
}

/**
 * Gère la soumission du formulaire de création d'utilisateur en AJAX.
 */
function initUserForm() {
    const form = document.getElementById("user-form");
    if (!form) return;

    form.addEventListener("submit", (e) => {
        e.preventDefault();

        const alertBox = document.getElementById("user-alert");
        const submitBtn = document.getElementById("user-submit-btn");
        alertBox.classList.add("hidden");
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Création...';

        const formData = new FormData(form);

        fetch(form.action, {
            method: "POST",
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    flashToast("Compte créé avec succès !", "success");
                    closeModal("user-modal");
                    window.location.reload();
                } else {
                    alertBox.innerText = data.message;
                    alertBox.classList.remove("hidden");
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = "Créer le compte";
                }
            })
            .catch(err => {
                console.error(err);
                alertBox.innerText = "Erreur de communication avec le serveur.";
                alertBox.classList.remove("hidden");
                submitBtn.disabled = false;
                submitBtn.innerHTML = "Créer le compte";
            });
    });
}

/**
 * Supprime une tâche (et ses sous-tâches en cascade grâce à la base de données)
 */
async function deleteTask(taskId) {
    if (window.currentUserRole > 2) {
        showAppToast("Vous n'avez pas les autorisations nécessaires pour supprimer des tâches.", "warning");
        return;
    }

    const confirmed = await confirmDialog({
        title: "Supprimer la tâche ?",
        message: "Cette action est irréversible et supprimera également toutes les sous-tâches associées.",
        confirmLabel: "Supprimer",
        danger: true
    });
    if (!confirmed) {
        return;
    }

    const formData = new FormData();
    formData.append("task_id", taskId);
    formData.append("csrf_token", window.csrfToken);

    fetch("index.php?route=task-delete", {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            flashToast("Tâche supprimée.", "success");
            window.location.reload();
        } else {
            showAppToast("Erreur : " + data.message, "error");
        }
    })
    .catch(err => {
        console.error(err);
        showAppToast("Une erreur est survenue lors de la suppression.", "error");
    });
}

/**
 * Supprime un utilisateur après confirmation.
 */
async function deleteUser(userId, userName) {
    const confirmed = await confirmDialog({
        title: "Supprimer le compte ?",
        message: `Le compte de ${userName} sera supprimé définitivement.`,
        confirmLabel: "Supprimer le compte",
        danger: true
    });
    if (!confirmed) {
        return;
    }

    const formData = new FormData();
    formData.append("user_id", userId);
    formData.append("csrf_token", window.csrfToken);

    fetch("index.php?route=user-delete", {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            flashToast("Compte supprimé avec succès !", "success");
            window.location.reload();
        } else {
            showAppToast(data.message, "error");
        }
    })
    .catch(err => {
        console.error(err);
        showAppToast("Erreur de communication avec le serveur.", "error");
    });
}

/**
 * Met à jour le pôle d'un utilisateur en AJAX.
 */
function updateUserPole(userId, poleId) {
    const formData = new FormData();
    formData.append("user_id", userId);
    formData.append("pole_id", poleId);
    formData.append("csrf_token", window.csrfToken);

    fetch("index.php?route=user-update-pole", {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            flashToast("Erreur : " + data.message, "error");
            window.location.reload();
        } else {
            flashToast("Pôle mis à jour.", "success");
            window.location.reload();
        }
    })
    .catch(err => {
        console.error(err);
        flashToast("Erreur de communication avec le serveur.", "error");
        window.location.reload();
    });
}

/**
 * Supprime un événement en AJAX.
 */
async function deleteEvent(eventId, eventTitle) {
    const confirmed = await confirmDialog({
        title: "Supprimer l'événement ?",
        message: `L'événement « ${eventTitle} » sera supprimé définitivement, avec toutes ses tâches et fichiers associés. Cette action est irréversible.`,
        confirmLabel: "Supprimer l'événement",
        danger: true
    });
    if (!confirmed) {
        return;
    }

    const formData = new FormData();
    formData.append("event_id", eventId);
    formData.append("csrf_token", window.csrfToken);

    fetch("index.php?route=event-delete", {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            flashToast("Événement supprimé avec succès !", "success");
            window.location.href = "index.php?route=dashboard";
        } else {
            showAppToast("Erreur : " + data.message, "error");
        }
    })
    .catch(err => {
        console.error(err);
        showAppToast("Erreur de communication avec le serveur.", "error");
    });
}



