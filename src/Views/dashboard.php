<!-- Injection du token CSRF global pour JavaScript -->
<script>
    window.csrfToken = "<?= $_SESSION['csrf_token'] ?>";
    window.currentUserRole = <?= $_SESSION['user_role_id'] ?>;
</script>
<?php
$roleId = (int)$_SESSION['user_role_id'];
$isAdmin = $roleId <= 1;
$canManageTasks = $roleId <= 2;

$daysFr = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$monthsFr = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$monthsShortFr = ['', 'janv.', 'févr.', 'mars', 'avril', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

$longDate = fn(int $ts): string => $daysFr[(int)date('w', $ts)] . ' ' . date('j', $ts) . ' ' . $monthsFr[(int)date('n', $ts)] . ' ' . date('Y', $ts);
// L'année n'est précisée que si ce n'est pas l'année en cours
$shortDate = fn(int $ts): string => date('j', $ts) . ' ' . $monthsShortFr[(int)date('n', $ts)] . (date('Y', $ts) !== date('Y') ? ' ' . date('Y', $ts) : '');
$hour = fn(int $ts): string => date('G', $ts) . ' h' . (date('i', $ts) !== '00' ? ' ' . date('i', $ts) : '');
$plural = fn(int $n, string $one, string $many): string => $n . ' ' . ($n > 1 ? $many : $one);
$tone = fn(array $event): string => 'tone-' . ((int)$event['id'] % 5);
?>

<div class="dashboard-container">

    <!-- Liste des événements -->
    <aside class="events-sidebar">
        <h2>Événements</h2>
        <div class="events-list">
            <?php if (empty($events)): ?>
                <p class="text-muted">Aucun événement disponible.</p>
            <?php endif; ?>
            <?php foreach ($events as $event): ?>
                <?php
                $startTs = strtotime($event['start_date']);
                $isActive = $selectedEvent && $selectedEvent['id'] == $event['id'];
                ?>
                <a href="index.php?route=dashboard&event_id=<?= $event['id'] ?>" class="event-item <?= $tone($event) ?> <?= $isActive ? 'active' : '' ?>" <?= $isActive ? 'aria-current="true"' : '' ?>>
                    <span class="event-date"><?= date('j', $startTs) ?><small><?= $monthsShortFr[(int)date('n', $startTs)] ?></small></span>
                    <span>
                        <span class="event-item-title"><?= htmlspecialchars($event['title']) ?></span>
                        <span class="event-item-sub"><?= $plural((int)$event['task_count'], 'tâche', 'tâches') ?><?= !empty($event['is_restricted']) ? ', privé' : '' ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if ($isAdmin): ?>
            <button type="button" class="btn btn-primary" onclick="openModal('event-modal')">Nouvel événement</button>
        <?php endif; ?>
    </aside>

    <!-- Événement sélectionné et ses tâches -->
    <section class="event-workspace">
        <?php if (!$selectedEvent): ?>
            <div class="event-hero">
                <svg viewBox="0 0 400 400" aria-hidden="true"><use href="#gyro"/></svg>
                <div>
                    <h1>Bienvenue dans ASERTask</h1>
                    <p><?= $isAdmin ? 'Choisissez un événement ou créez-en un pour organiser ses tâches.' : 'Choisissez un événement pour voir ses tâches.' ?></p>
                </div>
            </div>
        <?php else: ?>
            <?php
            $totalTasksCount = 0;
            $doneTasksCount = 0;
            $overdueTasksCount = 0;
            foreach ($tasksTree as $task) {
                foreach (array_merge([$task], $task['subtasks']) as $item) {
                    $totalTasksCount++;
                    if ($item['status'] === 'done') {
                        $doneTasksCount++;
                    } elseif (strtotime($item['due_date']) < time()) {
                        $overdueTasksCount++;
                    }
                }
            }
            $startTs = strtotime($selectedEvent['start_date']);
            $endTs = strtotime($selectedEvent['end_date']);
            $isSameDay = date('Y-m-d', $startTs) === date('Y-m-d', $endTs);
            ?>
            <div class="event-hero <?= $tone($selectedEvent) ?>">
                <svg viewBox="0 0 400 400" aria-hidden="true"><use href="#gyro"/></svg>
                <div>
                    <?php if (!empty($selectedEvent['is_restricted'])): ?>
                        <p class="event-private">Privé, visible par le bureau</p>
                    <?php endif; ?>
                    <h1><?= htmlspecialchars($selectedEvent['title']) ?></h1>
                    <?php if (!empty($selectedEvent['description'])): ?>
                        <p><?= nl2br(htmlspecialchars($selectedEvent['description'])) ?></p>
                    <?php endif; ?>
                </div>
                <div class="event-facts">
                    <?php if ($isSameDay): ?>
                        <p><?= ucfirst($longDate($startTs)) ?>, de <?= $hour($startTs) ?> à <?= $hour($endTs) ?></p>
                    <?php else: ?>
                        <p>Du <?= $longDate($startTs) ?>, <?= $hour($startTs) ?>, au <?= $longDate($endTs) ?>, <?= $hour($endTs) ?></p>
                    <?php endif; ?>
                    <p>Budget de <?= number_format((float)$selectedEvent['budget'], 2, ',', ' ') ?> €, organisé par <?= htmlspecialchars($selectedEvent['creator_name']) ?></p>
                    <?php if ($totalTasksCount > 0): ?>
                        <p><span id="kpi-progress"><?= $plural($doneTasksCount, 'étape terminée', 'étapes terminées') ?> sur <?= $totalTasksCount ?></span><span class="event-overdue" id="kpi-overdue"><?= $overdueTasksCount > 0 ? ', ' . $overdueTasksCount . ' en retard' : '' ?></span></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tasks-toolbar">
                <h2>Tâches</h2>
                <?php foreach (['all' => 'Toutes', 'todo' => 'À faire', 'doing' => 'En cours', 'done' => 'Terminées'] as $filterKey => $filterLabel): ?>
                    <button type="button" class="task-filter" data-filter="<?= $filterKey ?>" aria-pressed="<?= $filterKey === 'all' ? 'true' : 'false' ?>" onclick="filterTasks('<?= $filterKey ?>')"><?= $filterLabel ?></button>
                <?php endforeach; ?>
                <?php if ($canManageTasks): ?>
                    <button type="button" class="btn btn-primary" onclick="openAddTaskModal(null)">Ajouter une tâche</button>
                <?php endif; ?>
            </div>

            <div class="tasks-board">
                <?php if (empty($tasksTree)): ?>
                    <p class="empty-state">Aucune tâche pour cet événement.</p>
                <?php endif; ?>
                <?php foreach ($tasksTree as $task): ?>
                    <div class="task-card main-task" id="task-<?= $task['id'] ?>">
                        <?php $isSubtask = false; include __DIR__ . '/partials/task_row.php'; ?>
                        <?php $parentTask = $task; ?>
                        <?php foreach ($parentTask['subtasks'] as $task): ?>
                            <?php $task['parent_title'] = $parentTask['title']; ?>
                            <div class="task-card sub-task" id="task-<?= $task['id'] ?>">
                                <?php $isSubtask = true; include __DIR__ . '/partials/task_row.php'; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
                <p class="empty-state hidden" id="tasks-filter-empty">Aucune tâche avec ce statut.</p>
            </div>

            <?php if ($isAdmin): ?>
                <p class="empty-state">
                    <button type="button" class="btn-text-link is-danger" onclick="deleteEvent(<?= $selectedEvent['id'] ?>, <?= htmlspecialchars(json_encode($selectedEvent['title']), ENT_QUOTES) ?>)">Supprimer cet événement</button>
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<!-- ========================================================================= -->
<!-- MODALS (Boîtes de dialogue) -->
<!-- ========================================================================= -->

<!-- 1. Modal : Création d'Événement -->
<?php if ($_SESSION['user_role_id'] <= 1): ?>
<div id="event-modal" class="modal-overlay hidden">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Créer un nouvel événement</h3>
            <button type="button" class="modal-close" aria-label="Fermer" onclick="closeModal('event-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div id="event-alert" class="alert alert-danger hidden"></div>
            
            <form id="event-form" action="index.php?route=event-create" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="event_title">Titre de l'événement *</label>
                    <input type="text" id="event_title" name="title" required placeholder="Ex: Fête de la musique 2026">
                </div>

                <div class="form-group">
                    <label for="event_description">Description / Notes</label>
                    <textarea id="event_description" name="description" rows="3" placeholder="Description des objectifs de l'événement..."></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group col-6">
                        <label for="event_start_date">Date et Heure de début *</label>
                        <input type="datetime-local" id="event_start_date" name="start_date" required>
                    </div>
                    <div class="form-group col-6">
                        <label for="event_end_date">Date et Heure de fin *</label>
                        <input type="datetime-local" id="event_end_date" name="end_date" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="event_budget">Budget prévisionnel (€)</label>
                    <input type="number" id="event_budget" name="budget" step="0.01" min="0" value="0.00">
                </div>

                <label class="form-check" for="event_is_restricted">
                    <input type="checkbox" id="event_is_restricted" name="is_restricted" value="1">
                    <span>Événement privé
                        <small>Visible uniquement par la Présidence, la Trésorerie et le Secrétariat</small>
                    </span>
                </label>

                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('event-modal')">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer l'événement</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- 2. Modal : Création de Tâche / Sous-tâche -->
<?php if ($_SESSION['user_role_id'] <= 2): ?>
<div id="task-modal" class="modal-overlay hidden">
    <div class="modal-card">
        <div class="modal-header">
            <h3 id="task-modal-title">Ajouter une tâche</h3>
            <button type="button" class="modal-close" aria-label="Fermer" onclick="closeModal('task-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div id="task-alert" class="alert alert-danger hidden"></div>
            
            <form id="task-form" action="index.php?route=task-create" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="event_id" value="<?= $selectedEvent['id'] ?? '' ?>">
                <!-- parent_id est complété via JS si c'est une sous-tâche -->
                <input type="hidden" id="task_parent_id" name="parent_id" value="">

                <!-- Indicateur visuel du parent s'il y a lieu -->
                <div id="parent-task-indicator" class="alert alert-info hidden">
                    Sous-tâche de : <strong id="parent-task-name"></strong>
                </div>

                <div class="form-group">
                    <label for="task_title">Intitulé de la tâche *</label>
                    <input type="text" id="task_title" name="title" required placeholder="Ex: Installer la sonorisation">
                </div>

                <div class="form-group">
                    <label for="task_description">Description détaillée</label>
                    <textarea id="task_description" name="description" rows="3" placeholder="Détail des actions à mener pour cette tâche..."></textarea>
                </div>

                <div class="form-group">
                    <label for="task_remark">Remarque</label>
                    <textarea id="task_remark" name="remark" rows="2" placeholder="Remarque ou note complémentaire..."></textarea>
                </div>

                <?php if ($_SESSION['user_role_id'] <= 1): ?>
                <div class="form-group" id="admin-remark-group">
                    <label for="task_admin_remark">Note des administrateurs (privée)</label>
                    <textarea id="task_admin_remark" name="admin_remark" rows="2" placeholder="Note confidentielle visible uniquement par les administrateurs..."></textarea>
                </div>
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group col-6">
                        <label for="task_due_date">Date d'échéance *</label>
                        <input type="datetime-local" id="task_due_date" name="due_date" required>
                    </div>
                    <div class="form-group col-6">
                        <label for="task_assigned_to">Attribuée à</label>
                        <select id="task_assigned_to" name="assigned_to">
                            <option value="">Non attribuée</option>
                            <?php foreach ($allUsers as $user): ?>
                                <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['role_name']) ?><?= !empty($user['pole_name']) ? ' - ' . htmlspecialchars($user['pole_name']) : '' ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- SÉLECTION DES PÔLES CONCERNÉS -->
                <div class="form-group">
                    <span class="form-label">Pôles concernés par la tâche</span>
                    <div class="poles-selection-grid">
                        <?php foreach ($allPoles as $pole): ?>
                            <label class="pole-checkbox-label" id="label-pole-<?= $pole['id'] ?>">
                                <input type="checkbox" name="poles[]" value="<?= $pole['id'] ?>">
                                <span><?= htmlspecialchars($pole['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('task-modal')">Annuler</button>
                    <button type="submit" class="btn btn-primary" id="task-submit-btn">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- 3. Modal : Création d'Utilisateur -->
<?php if ($_SESSION['user_role_id'] <= 2): ?>
<div id="user-modal" class="modal-overlay hidden">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Créer un nouveau compte</h3>
            <button type="button" class="modal-close" aria-label="Fermer" onclick="closeModal('user-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div id="user-alert" class="alert alert-danger hidden"></div>
            
            <form id="user-form" action="index.php?route=user-create" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="user_name">Nom complet *</label>
                    <input type="text" id="user_name" name="name" required placeholder="Ex: Charlie Chargé de mission">
                </div>

                <div class="form-group">
                    <label for="user_email">Adresse email *</label>
                    <input type="email" id="user_email" name="email" required placeholder="Ex: cm@aser.org">
                </div>

                <div class="form-group">
                    <label for="user_password">Mot de passe (Min 6 caractères) *</label>
                    <input type="password" id="user_password" name="password" required placeholder="Mot de passe temporaire">
                </div>

                <div class="form-row">
                    <?php if ($_SESSION['user_role_id'] <= 1): ?>
                        <div class="form-group col-6">
                            <label for="user_role">Rôle de l'utilisateur *</label>
                            <select id="user_role" name="role_id" required>
                                <option value="3" selected>Chargé de mission</option>
                                <option value="2">Vice-Président</option>
                                <option value="1">Administrateur</option>
                                <?php if ($_SESSION['user_role_id'] === 0): ?>
                                    <option value="0">Développeur</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    <?php else: ?>
                        <!-- Si Vice-Président, le rôle est automatiquement Chargé de mission -->
                        <input type="hidden" name="role_id" value="3">
                    <?php endif; ?>

                    <div class="form-group <?= $_SESSION['user_role_id'] <= 1 ? 'col-6' : 'col-12' ?>">
                        <label for="user_pole">Pôle d'affectation</label>
                        <?php if ($_SESSION['user_role_id'] == 2 && $_SESSION['user_pole_id'] !== null): ?>
                            <?php 
                            $vpPoleName = '';
                            foreach ($allPoles as $pole) {
                                if ((int)$pole['id'] === (int)$_SESSION['user_pole_id']) {
                                    $vpPoleName = $pole['name'];
                                    break;
                                }
                            }
                            ?>
                            <select id="user_pole" name="pole_id" disabled>
                                <option value="<?= $_SESSION['user_pole_id'] ?>"><?= htmlspecialchars($vpPoleName) ?></option>
                            </select>
                            <input type="hidden" name="pole_id" value="<?= $_SESSION['user_pole_id'] ?>">
                        <?php else: ?>
                            <select id="user_pole" name="pole_id">
                                <option value="">Aucun pôle</option>
                                <?php foreach ($allPoles as $pole): ?>
                                    <option value="<?= $pole['id'] ?>"><?= htmlspecialchars($pole['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('user-modal')">Annuler</button>
                    <button type="submit" class="btn btn-primary" id="user-submit-btn">Créer le compte</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- 4. Modal : Gestion des Comptes -->
<?php if ($_SESSION['user_role_id'] <= 2): ?>
<div id="manage-users-modal" class="modal-overlay hidden">
    <div class="modal-card is-wide">
        <div class="modal-header">
            <h3>Comptes</h3>
            <button type="button" class="modal-close" aria-label="Fermer" onclick="closeModal('manage-users-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="users-intro">
                <p class="text-secondary">
                    <?php if ($_SESSION['user_role_id'] === 0): ?>
                        Vous avez un accès Développeur (Super Admin) : gestion totale de l'ensemble des comptes.
                    <?php elseif ($_SESSION['user_role_id'] === 1): ?>
                        Vous pouvez créer et supprimer les comptes Administrateurs, Vice-Présidents et Chargés de mission.
                    <?php else: ?>
                        Vous pouvez créer et supprimer uniquement les comptes Chargés de mission de votre pôle.
                    <?php endif; ?>
                </p>
                <button class="btn btn-primary" onclick="closeModal('manage-users-modal'); openModal('user-modal')">
                    Créer un compte
                </button>
            </div>
            
            <div class="table-scroll">
                <table class="user-management-table">
                    <thead>
                        <tr>
                            <th>Nom complet</th>
                            <th>Adresse email</th>
                            <th>Rôle</th>
                            <th>Pôle</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $visibleUsers = [];
                        foreach ($allUsers as $user) {
                            if ($_SESSION['user_role_id'] <= 1) {
                                $visibleUsers[] = $user;
                            } elseif ($_SESSION['user_role_id'] == 2 && $_SESSION['user_pole_id'] !== null && $user['role_name'] === 'Chargé de mission' && (int)$user['pole_id'] === (int)$_SESSION['user_pole_id']) {
                                $visibleUsers[] = $user;
                            }
                        }
                        ?>
                        <?php if (empty($visibleUsers)): ?>
                            <tr>
                                <td colspan="5">
                                    Aucun compte utilisateur à gérer.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($visibleUsers as $user): ?>
                                <?php $isTargetDev = ((int)$user['role_id'] === 0 || $user['role_name'] === 'Développeur'); ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($user['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td><?= htmlspecialchars($user['role_name']) ?></td>
                                    <td>
                                        <?php $canEditTargetPole = ($_SESSION['user_role_id'] === 0) || ($_SESSION['user_role_id'] === 1 && !$isTargetDev); ?>
                                        <select class="user-pole-select" onchange="updateUserPole(<?= $user['id'] ?>, this.value)" <?= !$canEditTargetPole ? 'disabled title="Compte protégé"' : '' ?>>
                                            <?php if ($_SESSION['user_role_id'] <= 1): ?>
                                                <option value="">Aucun</option>
                                                <?php foreach ($allPoles as $pole): ?>
                                                    <option value="<?= $pole['id'] ?>" <?= $user['pole_id'] == $pole['id'] ? 'selected' : '' ?>><?= htmlspecialchars($pole['name']) ?></option>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <option value="">Aucun</option>
                                                <?php 
                                                $vpPoleName = '';
                                                foreach ($allPoles as $pole) {
                                                    if ((int)$pole['id'] === (int)$_SESSION['user_pole_id']) {
                                                        $vpPoleName = $pole['name'];
                                                        break;
                                                    }
                                                }
                                                ?>
                                                <option value="<?= $_SESSION['user_pole_id'] ?>" selected><?= htmlspecialchars($vpPoleName) ?></option>
                                            <?php endif; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                            <button type="button" class="btn-text-link is-danger" disabled title="Vous ne pouvez pas supprimer votre propre compte">Supprimer</button>
                                        <?php elseif ($isTargetDev && $_SESSION['user_role_id'] !== 0): ?>
                                            <button type="button" class="btn-text-link is-danger" disabled title="Compte Développeur protégé (immunité)">Supprimer</button>
                                        <?php else: ?>
                                            <button type="button" class="btn-text-link is-danger" onclick="deleteUser(<?= $user['id'] ?>, <?= htmlspecialchars(json_encode($user['name']), ENT_QUOTES) ?>)" title="Supprimer ce compte">Supprimer</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

