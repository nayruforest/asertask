<!-- Injection du token CSRF global pour JavaScript -->
<script>
    window.csrfToken = "<?= $_SESSION['csrf_token'] ?>";
    window.currentUserRole = <?= $_SESSION['user_role_id'] ?>;
</script>

<div class="dashboard-container">
    
    <!-- BARRE LATÉRALE : Liste des Événements -->
    <aside class="events-sidebar">
        <div class="sidebar-header">
            <h2><i class="fa-solid fa-folder-open"></i> Événements</h2>
            <?php if ($_SESSION['user_role_id'] <= 1): ?>
                <button class="btn btn-icon-only btn-primary" onclick="openModal('event-modal')" title="Créer un événement">
                    <i class="fa-solid fa-plus"></i>
                </button>
            <?php endif; ?>
        </div>

        <div class="events-list">
            <?php if (empty($events)): ?>
                <div class="empty-state">
                    <i class="fa-solid fa-calendar-xmark"></i>
                    <p>Aucun événement disponible.</p>
                </div>
            <?php else: ?>
                <?php foreach ($events as $event): ?>
                    <a href="index.php?route=dashboard&event_id=<?= $event['id'] ?>" 
                       class="event-item <?= $selectedEvent && $selectedEvent['id'] == $event['id'] ? 'active' : '' ?>">
                        <div class="event-item-info">
                            <span class="event-item-title">
                                <?= htmlspecialchars($event['title']) ?>
                                <?php if (!empty($event['is_restricted'])): ?>
                                    <i class="fa-solid fa-lock" style="color: var(--text-muted); margin-left: 0.25rem; font-size: 0.75rem;" title="Bureau restreint"></i>
                                <?php endif; ?>
                            </span>
                            <span class="event-item-date">
                                <i class="fa-regular fa-clock"></i> 
                                <?= date('d/m/Y', strtotime($event['start_date'])) ?>
                            </span>
                        </div>
                        <span class="badge badge-neutral"><?= $event['task_count'] ?> tâches</span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>

    <!-- SECTION PRINCIPALE : Détails de l'événement et Tableau des tâches -->
    <section class="event-workspace">
        <?php if (!$selectedEvent): ?>
            <div class="workspace-empty">
                <i class="fa-solid fa-network-wired workspace-empty-icon"></i>
                <h2>Bienvenue dans AserTask</h2>
                <p>Sélectionnez un événement dans le panneau latéral pour afficher les tâches et fichiers associés, ou créez un nouvel événement si vous êtes administrateur.</p>
            </div>
        <?php else: ?>
            
            <!-- En-tête de l'événement actif -->
            <div class="workspace-header">
                <div class="event-details">
                    <h1>
                        <?= htmlspecialchars($selectedEvent['title']) ?>
                        <?php if (!empty($selectedEvent['is_restricted'])): ?>
                            <span class="badge badge-neutral" style="margin-left: 0.5rem; font-size: 0.8rem; background-color: var(--danger-bg); color: var(--danger-text); border: 1px solid var(--danger-border); vertical-align: middle; display: inline-flex; align-items: center; gap: 0.25rem;">
                                <i class="fa-solid fa-lock"></i> Privé (Bureau)
                            </span>
                        <?php endif; ?>
                    </h1>
                    <div class="event-metadata">
                        <span><i class="fa-solid fa-calendar-days"></i> Du <strong><?= date('d/m/Y H:i', strtotime($selectedEvent['start_date'])) ?></strong> au <strong><?= date('d/m/Y H:i', strtotime($selectedEvent['end_date'])) ?></strong></span>
                        <span><i class="fa-solid fa-wallet"></i> Budget : <strong><?= number_format($selectedEvent['budget'], 2, ',', ' ') ?> €</strong></span>
                        <span><i class="fa-solid fa-user-tie"></i> Organisé par <strong><?= htmlspecialchars($selectedEvent['creator_name']) ?></strong></span>
                    </div>
                    <?php if (!empty($selectedEvent['description'])): ?>
                        <p class="event-desc"><?= nl2br(htmlspecialchars($selectedEvent['description'])) ?></p>
                    <?php endif; ?>
                </div>
                
                <!-- Bouton d'action pour ajouter des tâches -->
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <?php if ($_SESSION['user_role_id'] <= 2): ?>
                        <button class="btn btn-primary" onclick="openAddTaskModal(null)">
                            <i class="fa-solid fa-circle-plus"></i> Ajouter une tâche
                        </button>
                    <?php endif; ?>
                    <?php if ($_SESSION['user_role_id'] <= 1): ?>
                        <button class="btn btn-danger" onclick="deleteEvent(<?= $selectedEvent['id'] ?>, '<?= htmlspecialchars($selectedEvent['title'], ENT_QUOTES) ?>')" title="Supprimer cet événement">
                            <i class="fa-solid fa-trash-can"></i> Supprimer l'événement
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php
            // Calculer les statistiques de l'événement en temps réel
            $totalTasksCount = 0;
            $doneTasksCount = 0;
            $doingTasksCount = 0;
            $todoTasksCount = 0;
            $overdueTasksCount = 0;

            if (!empty($tasksTree)) {
                foreach ($tasksTree as $task) {
                    $totalTasksCount++;
                    if ($task['status'] === 'done') {
                        $doneTasksCount++;
                    } else {
                        if ($task['status'] === 'doing') $doingTasksCount++;
                        else $todoTasksCount++;
                        
                        if (strtotime($task['due_date']) < time()) {
                            $overdueTasksCount++;
                        }
                    }
                    
                    if (!empty($task['subtasks'])) {
                        foreach ($task['subtasks'] as $sub) {
                            $totalTasksCount++;
                            if ($sub['status'] === 'done') {
                                $doneTasksCount++;
                            } else {
                                if ($sub['status'] === 'doing') $doingTasksCount++;
                                else $todoTasksCount++;
                                
                                if (strtotime($sub['due_date']) < time()) {
                                    $overdueTasksCount++;
                                }
                            }
                        }
                    }
                }
            }
            $completionRate = $totalTasksCount > 0 ? round(($doneTasksCount / $totalTasksCount) * 100) : 0;
            ?>

            <!-- SECTION STATISTIQUES ÉVÉNEMENT (KPIs) -->
            <div class="event-stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-tasks"><i class="fa-solid fa-list-check"></i></div>
                    <div class="stat-details">
                        <span class="stat-label">Tâches totales</span>
                        <span class="stat-value" id="kpi-total-tasks"><?= $totalTasksCount ?></span>
                        <span class="stat-sub">
                            <span id="kpi-tasks-sub-counts"><?= $doingTasksCount ?> en cours, <?= $todoTasksCount ?> à faire</span>
                            <?php if ($overdueTasksCount > 0): ?>
                                <strong class="text-danger" id="kpi-overdue-alert" style="color: var(--danger-text); display: block; margin-top: 0.25rem;">
                                    <i class="fa-solid fa-triangle-exclamation"></i> <?= $overdueTasksCount ?> en retard !
                                </strong>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-progress"><i class="fa-solid fa-chart-line"></i></div>
                    <div class="stat-details">
                        <span class="stat-label">Progression</span>
                        <span class="stat-value" id="kpi-progression-rate"><?= $completionRate ?>%</span>
                        <div class="stat-progress-bar">
                            <div class="stat-progress-fill" id="kpi-progress-fill" style="width: <?= $completionRate ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon icon-budget"><i class="fa-solid fa-coins"></i></div>
                    <div class="stat-details">
                        <span class="stat-label">Budget alloué</span>
                        <span class="stat-value"><?= number_format($selectedEvent['budget'], 0, ',', ' ') ?> €</span>
                        <span class="stat-sub">Prévisionnel global</span>
                    </div>
                </div>
            </div>
            <!-- Liste des tâches hiérarchiques (Arbre à 2 niveaux) -->
            <div class="tasks-board">
                <h2><i class="fa-solid fa-list-check"></i> Plan d'action de l'événement</h2>
                
                <?php if (empty($tasksTree)): ?>
                    <div class="empty-state card-empty">
                        <i class="fa-solid fa-circle-check"></i>
                        <p>Aucune tâche n'a été créée pour cet événement.</p>
                        <?php if ($_SESSION['user_role_id'] <= 2): ?>
                            <button class="btn btn-secondary btn-sm" onclick="openAddTaskModal(null)">Créer la première tâche</button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="tasks-tree">
                        <?php foreach ($tasksTree as $task): ?>
                            
                            <!-- TÂCHE PRINCIPALE (Niveau 1) -->
                             <?php $isMainTaskOverdue = strtotime($task['due_date']) < time() && $task['status'] !== 'done'; ?>
                             <div class="task-card main-task <?= $isMainTaskOverdue ? 'task-overdue' : '' ?>" id="task-<?= $task['id'] ?>">
                                 <div class="task-header">
                                     <div class="task-title-group">
                                         <span class="task-drag-handle"><i class="fa-solid fa-folder"></i></span>
                                         <h3 class="task-title">
                                             <?= htmlspecialchars($task['title']) ?>
                                             <?php if ($isMainTaskOverdue): ?>
                                                 <span class="badge-overdue-tag"><i class="fa-solid fa-triangle-exclamation"></i> En retard</span>
                                             <?php endif; ?>
                                         </h3>
                                     </div>
                                    <div class="task-meta">
                                        <span class="task-due-date <?= strtotime($task['due_date']) < time() && $task['status'] !== 'done' ? 'overdue' : '' ?>">
                                            <i class="fa-solid fa-calendar-day"></i> Échéance : <?= date('d/m/Y', strtotime($task['due_date'])) ?>
                                        </span>
                                        <?php if (!empty($task['assignee_name'])): ?>
                                            <span class="task-assignee"><i class="fa-solid fa-user"></i> <?= htmlspecialchars($task['assignee_name']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($task['poles'])): ?>
                                            <span class="task-poles">
                                                <i class="fa-solid fa-people-group"></i>
                                                <?php foreach ($task['poles'] as $pole): ?>
                                                    <span class="badge-pole" title="<?= htmlspecialchars($pole['name']) ?>"><?= htmlspecialchars($pole['name']) ?></span>
                                                <?php endforeach; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if (!empty($task['description'])): ?>
                                    <p class="task-description"><?= nl2br(htmlspecialchars($task['description'])) ?></p>
                                <?php endif; ?>

                                <?php if (!empty($task['remark'])): ?>
                                    <p class="task-remark" style="font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 1rem; padding-left: 0.75rem; border-left: 2px dashed var(--border-color);">
                                        <i class="fa-solid fa-comment-dots"></i> <strong>Remarque :</strong> <?= nl2br(htmlspecialchars($task['remark'])) ?>
                                    </p>
                                <?php endif; ?>

                                <?php if ($_SESSION['user_role_id'] <= 1 && !empty($task['admin_remark'])): ?>
                                    <p class="task-admin-remark" style="font-size: 0.9rem; color: #f87171; margin-bottom: 1rem; padding-left: 0.75rem; border-left: 2px solid rgba(248, 113, 113, 0.4); background: rgba(248, 113, 113, 0.08); padding-top: 0.25rem; padding-bottom: 0.25rem;">
                                        <i class="fa-solid fa-user-shield"></i> <strong>Remarque Admin :</strong> <?= nl2br(htmlspecialchars($task['admin_remark'])) ?>
                                    </p>
                                <?php endif; ?>

                                <!-- Gestion du Statut (Chargé de mission, Vice-Président et Admin peuvent modifier) -->
                                <div class="task-actions-row">
                                    <div class="status-selector-container">
                                        <label for="status-<?= $task['id'] ?>">Statut :</label>
                                        <select id="status-<?= $task['id'] ?>" class="status-select status-<?= $task['status'] ?>" 
                                                onchange="updateTaskStatus(<?= $task['id'] ?>, this.value)">
                                            <option value="todo" <?= $task['status'] === 'todo' ? 'selected' : '' ?>>À faire</option>
                                            <option value="doing" <?= $task['status'] === 'doing' ? 'selected' : '' ?>>En cours</option>
                                            <option value="done" <?= $task['status'] === 'done' ? 'selected' : '' ?>>Terminé</option>
                                        </select>
                                    </div>

                                    <div class="task-buttons">
                                        <?php if ($_SESSION['user_role_id'] <= 2): ?>
                                            <button class="btn btn-link btn-sm" onclick="openAddTaskModal(<?= $task['id'] ?>, '<?= htmlspecialchars($task['title'], ENT_QUOTES) ?>')">
                                                <i class="fa-solid fa-level-down-alt"></i> Ajouter une sous-tâche
                                            </button>
                                            <button class="btn btn-link btn-sm" onclick="openEditTaskModal(<?= htmlspecialchars(json_encode($task), ENT_QUOTES, 'UTF-8') ?>)">
                                                <i class="fa-solid fa-pen-to-square"></i> Modifier
                                            </button>
                                            <button class="btn btn-link btn-sm text-danger" style="color: var(--danger-text);" onclick="deleteTask(<?= $task['id'] ?>)">
                                                <i class="fa-solid fa-trash-can"></i> Supprimer
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- SOUS-TÂCHES (Niveau 2) -->
                                <?php if (!empty($task['subtasks'])): ?>
                                    <div class="subtasks-container">
                                        <?php foreach ($task['subtasks'] as $subtask): ?>
                                            <?php $subtask['parent_title'] = $task['title']; ?>
                                             <?php $isSubTaskOverdue = strtotime($subtask['due_date']) < time() && $subtask['status'] !== 'done'; ?>
                                             <div class="task-card sub-task <?= $isSubTaskOverdue ? 'task-overdue' : '' ?>" id="task-<?= $subtask['id'] ?>">
                                                 <div class="task-header">
                                                     <div class="task-title-group">
                                                         <span class="task-drag-handle"><i class="fa-solid fa-arrow-right-long"></i></span>
                                                         <h4 class="task-title">
                                                             <?= htmlspecialchars($subtask['title']) ?>
                                                             <?php if ($isSubTaskOverdue): ?>
                                                                 <span class="badge-overdue-tag"><i class="fa-solid fa-triangle-exclamation"></i> En retard</span>
                                                             <?php endif; ?>
                                                         </h4>
                                                     </div>
                                                    <div class="task-meta">
                                                        <span class="task-due-date <?= strtotime($subtask['due_date']) < time() && $subtask['status'] !== 'done' ? 'overdue' : '' ?>">
                                                            <i class="fa-solid fa-calendar-day"></i> <?= date('d/m/Y', strtotime($subtask['due_date'])) ?>
                                                        </span>
                                                         <?php if (!empty($subtask['assignee_name'])): ?>
                                                             <span class="task-assignee"><i class="fa-solid fa-user"></i> <?= htmlspecialchars($subtask['assignee_name']) ?></span>
                                                         <?php endif; ?>
                                                         <?php if (!empty($subtask['poles'])): ?>
                                                             <span class="task-poles">
                                                                 <i class="fa-solid fa-people-group"></i>
                                                                 <?php foreach ($subtask['poles'] as $pole): ?>
                                                                     <span class="badge-pole" title="<?= htmlspecialchars($pole['name']) ?>"><?= htmlspecialchars($pole['name']) ?></span>
                                                                 <?php endforeach; ?>
                                                             </span>
                                                         <?php endif; ?>
                                                    </div>
                                                </div>

                                                <?php if (!empty($subtask['description'])): ?>
                                                    <p class="task-description"><?= nl2br(htmlspecialchars($subtask['description'])) ?></p>
                                                <?php endif; ?>

                                                 <?php if (!empty($subtask['remark'])): ?>
                                                    <p class="task-remark" style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.75rem; padding-left: 0.75rem; border-left: 2px dashed var(--border-color);">
                                                        <i class="fa-solid fa-comment-dots"></i> <strong>Remarque :</strong> <?= nl2br(htmlspecialchars($subtask['remark'])) ?>
                                                    </p>
                                                <?php endif; ?>

                                                <?php if ($_SESSION['user_role_id'] <= 1 && !empty($subtask['admin_remark'])): ?>
                                                    <p class="task-admin-remark" style="font-size: 0.85rem; color: #f87171; margin-bottom: 0.75rem; padding-left: 0.75rem; border-left: 2px solid rgba(248, 113, 113, 0.4); background: rgba(248, 113, 113, 0.08); padding-top: 0.25rem; padding-bottom: 0.25rem;">
                                                        <i class="fa-solid fa-user-shield"></i> <strong>Remarque Admin :</strong> <?= nl2br(htmlspecialchars($subtask['admin_remark'])) ?>
                                                    </p>
                                                <?php endif; ?>

                                                <div class="task-actions-row">
                                                    <div class="status-selector-container">
                                                        <label for="status-<?= $subtask['id'] ?>">Statut :</label>
                                                        <select id="status-<?= $subtask['id'] ?>" class="status-select status-<?= $subtask['status'] ?>" 
                                                                onchange="updateTaskStatus(<?= $subtask['id'] ?>, this.value)">
                                                            <option value="todo" <?= $subtask['status'] === 'todo' ? 'selected' : '' ?>>À faire</option>
                                                            <option value="doing" <?= $subtask['status'] === 'doing' ? 'selected' : '' ?>>En cours</option>
                                                            <option value="done" <?= $subtask['status'] === 'done' ? 'selected' : '' ?>>Terminé</option>
                                                        </select>
                                                    </div>
                                                    <?php if ($_SESSION['user_role_id'] <= 2): ?>
                                                        <div class="task-buttons">
                                                            <button class="btn btn-link btn-sm" onclick="openEditTaskModal(<?= htmlspecialchars(json_encode($subtask), ENT_QUOTES, 'UTF-8') ?>)">
                                                                <i class="fa-solid fa-pen-to-square"></i> Modifier
                                                            </button>
                                                            <button class="btn btn-link btn-sm text-danger" style="color: var(--danger-text);" onclick="deleteTask(<?= $subtask['id'] ?>)">
                                                                <i class="fa-solid fa-trash-can"></i> Supprimer
                                                            </button>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Fichiers joints pour la sous-tâche -->
                                                <?php if (!empty($subtask['files'])): ?>
                                                    <div class="task-attachments">
                                                        <h4><i class="fa-solid fa-paperclip"></i> Fichiers joints :</h4>
                                                        <ul class="file-list">
                                                            <?php foreach ($subtask['files'] as $file): ?>
                                                                <li>
                                                                    <a href="<?= $file['file_url'] ?>" target="_blank" class="file-link">
                                                                        <i class="fa-solid fa-file-image"></i> <?= htmlspecialchars($file['file_name']) ?>
                                                                    </a>
                                                                    <span class="file-uploader">(Par <?= htmlspecialchars($file['uploader_name']) ?>)</span>
                                                                </li>
                                                            <?php endforeach; ?>
                                                        </ul>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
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
            <h3><i class="fa-solid fa-calendar-plus"></i> Créer un nouvel événement</h3>
            <button class="modal-close" onclick="closeModal('event-modal')">&times;</button>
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

                <div class="form-group" style="flex-direction: row; align-items: center; gap: 0.5rem; margin-top: 0.5rem; margin-bottom: 1.5rem;">
                    <input type="checkbox" id="event_is_restricted" name="is_restricted" value="1" style="cursor: pointer; width: 1.2rem; height: 1.2rem; accent-color: var(--primary);">
                    <label for="event_is_restricted" style="cursor: pointer; font-weight: 500; display: flex; flex-direction: column; gap: 0.15rem;">
                        <span style="font-size: 0.9rem; color: var(--text-primary);">Événement privé (Bureau restreint)</span>
                        <small style="font-size: 0.75rem; color: var(--text-muted); font-weight: 400;">Visible uniquement par la Présidence, la Trésorerie et le Secrétariat</small>
                    </label>
                </div>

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
            <h3 id="task-modal-title"><i class="fa-solid fa-tasks"></i> Ajouter une tâche</h3>
            <button class="modal-close" onclick="closeModal('task-modal')">&times;</button>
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
                    <label for="task_admin_remark" style="color: #f87171;"><i class="fa-solid fa-user-shield"></i> Remarque Administrateur (Privé)</label>
                    <textarea id="task_admin_remark" name="admin_remark" rows="2" placeholder="Note confidentielle visible uniquement par les administrateurs..." style="border-color: var(--danger-border); background-color: rgba(248, 113, 113, 0.08);"></textarea>
                </div>
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group col-6">
                        <label for="task_due_date">Date d'échéance *</label>
                        <input type="datetime-local" id="task_due_date" name="due_date" required>
                    </div>
                    <div class="form-group col-6">
                        <label for="task_assigned_to">Vice-Président / Chargé de mission assigné</label>
                        <select id="task_assigned_to" name="assigned_to">
                            <option value="">-- Non assignée --</option>
                            <?php foreach ($allUsers as $user): ?>
                                <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['role_name']) ?><?= !empty($user['pole_name']) ? ' - ' . htmlspecialchars($user['pole_name']) : '' ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- SÉLECTION DES PÔLES CONCERNÉS -->
                <div class="form-group">
                    <label>Pôles concernés par la tâche</label>
                    <div class="poles-selection-grid">
                        <?php foreach ($allPoles as $pole): ?>
                            <label class="pole-checkbox-label" id="label-pole-<?= $pole['id'] ?>">
                                <input type="checkbox" name="poles[]" value="<?= $pole['id'] ?>" onchange="togglePoleLabelSelected(this)">
                                <span><?= htmlspecialchars($pole['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ZONE DE TÉLÉVERSEMENT DE FICHIER (Google Drive) -->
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
            <h3><i class="fa-solid fa-user-plus"></i> Créer un nouveau compte</h3>
            <button class="modal-close" onclick="closeModal('user-modal')">&times;</button>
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
                                <option value="">-- Aucun pôle --</option>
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
    <div class="modal-card" style="max-width: 800px; width: 95%;">
        <div class="modal-header">
            <h3><i class="fa-solid fa-users-gear"></i> Gestion des comptes</h3>
            <button class="modal-close" onclick="closeModal('manage-users-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; gap: 1rem; flex-wrap: wrap;">
                <p class="text-secondary" style="font-size: 0.95rem; margin: 0;">
                    <?php if ($_SESSION['user_role_id'] === 0): ?>
                        Vous avez un accès Développeur (Super Admin) : gestion totale de l'ensemble des comptes.
                    <?php elseif ($_SESSION['user_role_id'] === 1): ?>
                        Vous pouvez créer et supprimer les comptes Administrateurs, Vice-Présidents et Chargés de mission.
                    <?php else: ?>
                        Vous pouvez créer et supprimer uniquement les comptes Chargés de mission de votre pôle.
                    <?php endif; ?>
                </p>
                <button class="btn btn-primary btn-sm" onclick="closeModal('manage-users-modal'); openModal('user-modal')">
                    <i class="fa-solid fa-user-plus"></i> Créer un compte
                </button>
            </div>
            
            <div style="overflow-x: auto; max-height: 400px;">
                <table class="user-management-table">
                    <thead>
                        <tr>
                            <th>Nom complet</th>
                            <th>Adresse email</th>
                            <th>Rôle</th>
                            <th>Pôle</th>
                            <th style="width: 80px; text-align: center;">Actions</th>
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
                                <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 2rem;">
                                    Aucun compte utilisateur à gérer.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($visibleUsers as $user): ?>
                                <?php $isTargetDev = ((int)$user['role_id'] === 0 || $user['role_name'] === 'Développeur'); ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($user['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td>
                                        <?php 
                                            $roleClass = 'badge-volunteer';
                                            if ($user['role_name'] === 'Développeur') $roleClass = 'badge-dev';
                                            elseif ($user['role_name'] === 'Administrateur') $roleClass = 'badge-admin';
                                            elseif ($user['role_name'] === 'Vice-Président') $roleClass = 'badge-resp';
                                        ?>
                                        <span class="role-badge <?= $roleClass ?>" style="font-size: 0.65rem; padding: 0.15rem 0.5rem; text-transform: uppercase;">
                                            <?= htmlspecialchars($user['role_name']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php $canEditTargetPole = ($_SESSION['user_role_id'] === 0) || ($_SESSION['user_role_id'] === 1 && !$isTargetDev); ?>
                                        <select class="user-pole-select" onchange="updateUserPole(<?= $user['id'] ?>, this.value)" <?= !$canEditTargetPole ? 'disabled title="Compte protégé"' : '' ?> style="padding: 0.25rem 0.5rem; font-size: 0.85rem; border-radius: var(--radius-sm); border: 1px solid var(--border-color); background: <?= !$canEditTargetPole ? '#161f33' : '#1c2742' ?>; color: var(--text-primary); cursor: <?= !$canEditTargetPole ? 'not-allowed' : 'pointer' ?>; transition: var(--transition);">
                                            <?php if ($_SESSION['user_role_id'] <= 1): ?>
                                                <option value="">-- Aucun --</option>
                                                <?php foreach ($allPoles as $pole): ?>
                                                    <option value="<?= $pole['id'] ?>" <?= $user['pole_id'] == $pole['id'] ? 'selected' : '' ?>><?= htmlspecialchars($pole['name']) ?></option>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <option value="">-- Aucun --</option>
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
                                    <td style="text-align: center;">
                                        <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                            <button class="btn-danger-sm" disabled title="Vous ne pouvez pas supprimer votre propre compte">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        <?php elseif ($isTargetDev && $_SESSION['user_role_id'] !== 0): ?>
                                            <button class="btn-danger-sm" disabled style="opacity: 0.5; cursor: not-allowed;" title="Compte Développeur protégé (immunité)">
                                                <i class="fa-solid fa-shield-halved"></i>
                                            </button>
                                        <?php else: ?>
                                            <button class="btn-danger-sm" onclick="deleteUser(<?= $user['id'] ?>, '<?= htmlspecialchars($user['name'], ENT_QUOTES) ?>')" title="Supprimer ce compte">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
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

