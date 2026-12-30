<?php
// Ligne d'une tâche ou d'une sous-tâche.
// Variables attendues : $task, $isSubtask, $isAdmin, $canManageTasks, $shortDate
$dueTs = strtotime($task['due_date']);
// La note des administrateurs ne doit pas partir dans le HTML des autres rôles
$editableTask = array_diff_key($task, $isAdmin ? ['subtasks' => true] : ['subtasks' => true, 'admin_remark' => true]);
$statusLabels = ['todo' => 'À faire', 'doing' => 'En cours', 'done' => 'Terminée'];
?>
<div class="task-row">
    <button type="button" class="task-check" onclick="cycleTaskStatus(<?= $task['id'] ?>)" title="Passer au statut suivant" aria-label="Passer « <?= htmlspecialchars($task['title']) ?> » au statut suivant"></button>
    <div class="task-main">
        <h3 class="task-title"><?= htmlspecialchars($task['title']) ?></h3>
        <?php if (!empty($task['description'])): ?>
            <p class="task-text"><?= nl2br(htmlspecialchars($task['description'])) ?></p>
        <?php endif; ?>
        <?php if (!empty($task['poles'])): ?>
            <p class="task-poles"><?= htmlspecialchars(implode(', ', array_column($task['poles'], 'name'))) ?></p>
        <?php endif; ?>
        <?php if (!empty($task['remark'])): ?>
            <p class="task-remark"><?= nl2br(htmlspecialchars($task['remark'])) ?></p>
        <?php endif; ?>
        <?php if ($isAdmin && !empty($task['admin_remark'])): ?>
            <p class="task-admin-remark">Note des administrateurs : <?= nl2br(htmlspecialchars($task['admin_remark'])) ?></p>
        <?php endif; ?>
        <?php if ($canManageTasks): ?>
            <div class="task-buttons">
                <button type="button" class="btn-text-link" onclick="openEditTaskModal(<?= htmlspecialchars(json_encode($editableTask), ENT_QUOTES, 'UTF-8') ?>)">Modifier</button>
                <?php if (!$isSubtask): ?>
                    <button type="button" class="btn-text-link" onclick="openAddTaskModal(<?= $task['id'] ?>, <?= htmlspecialchars(json_encode($task['title']), ENT_QUOTES) ?>)">Ajouter une sous-tâche</button>
                <?php endif; ?>
                <button type="button" class="btn-text-link is-danger" onclick="deleteTask(<?= $task['id'] ?>)">Supprimer</button>
            </div>
        <?php endif; ?>
    </div>
    <span class="task-assignee"><?= !empty($task['assignee_name']) ? htmlspecialchars($task['assignee_name']) : 'Non attribuée' ?></span>
    <span class="task-due"><?= $shortDate($dueTs) ?><?php if ($dueTs < time()): ?><span class="badge-overdue-tag">En retard</span><?php endif; ?></span>
    <select id="status-<?= $task['id'] ?>" class="status-select status-<?= $task['status'] ?>" aria-label="Statut" onchange="updateTaskStatus(<?= $task['id'] ?>, this.value)">
        <?php foreach ($statusLabels as $statusKey => $statusLabel): ?>
            <option value="<?= $statusKey ?>" <?= $task['status'] === $statusKey ? 'selected' : '' ?>><?= $statusLabel ?></option>
        <?php endforeach; ?>
    </select>
</div>
