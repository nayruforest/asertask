<?php
namespace Src\Models;

use Src\Database\DB;
use PDO;

class Task {
    /**
     * Crée une nouvelle tâche (ou sous-tâche) en base de données.
     * 
     * @param array $data
     * @return int L'ID de la tâche créée.
     */
    public static function create(array $data): int {
        $db = DB::getInstance();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO tasks (event_id, parent_id, title, description, due_date, status, assigned_to, remark, admin_remark)
                VALUES (:event_id, :parent_id, :title, :description, :due_date, :status, :assigned_to, :remark, :admin_remark)
            ");

            $stmt->execute([
                'event_id'     => $data['event_id'],
                'parent_id'    => $data['parent_id'] ?? null,
                'title'        => $data['title'],
                'description'  => $data['description'] ?? null,
                'due_date'     => $data['due_date'],
                'status'       => $data['status'] ?? 'todo',
                'assigned_to'  => $data['assigned_to'] ?? null,
                'remark'       => $data['remark'] ?? null,
                'admin_remark' => $data['admin_remark'] ?? null
            ]);

            $taskId = (int)$db->lastInsertId();

            if (!empty($data['poles']) && is_array($data['poles'])) {
                $stmtPole = $db->prepare("INSERT INTO task_poles (task_id, pole_id) VALUES (:task_id, :pole_id)");
                foreach ($data['poles'] as $poleId) {
                    $stmtPole->execute([
                        'task_id' => $taskId,
                        'pole_id' => (int)$poleId
                    ]);
                }
            }

            $db->commit();
            return $taskId;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Récupère une tâche par son ID avec les informations sur son parent ou l'assigné.
     * 
     * @param int $id
     * @return array|null
     */
    public static function findById(int $id): ?array {
        $db = DB::getInstance();
        $stmt = $db->prepare("
            SELECT t.*, u.name as assignee_name, u.email as assignee_email,
                   p.title as parent_title
            FROM tasks t
            LEFT JOIN users u ON t.assigned_to = u.id
            LEFT JOIN tasks p ON t.parent_id = p.id
            WHERE t.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $task = $stmt->fetch();
        if ($task) {
            $task['poles'] = self::getAssociatedPoles($id);
        }
        return $task ?: null;
    }

    /**
     * Récupère toutes les tâches d'un événement sous forme d'arbre (tâches principales + sous-tâches).
     * 
     * @param int $eventId
     * @return array
     */
    public static function getTreeByEvent(int $eventId): array {
        $db = DB::getInstance();
        
        // On récupère toutes les tâches de l'événement d'un coup
        $stmt = $db->prepare("
            SELECT t.*, u.name as assignee_name,
                   0 as file_count
            FROM tasks t
            LEFT JOIN users u ON t.assigned_to = u.id
            WHERE t.event_id = :event_id
            ORDER BY t.parent_id ASC, t.due_date ASC
        ");
        $stmt->execute(['event_id' => $eventId]);
        $allTasks = $stmt->fetchAll();

        // Structuration en arbre parent/enfant (limité à 2 niveaux pour correspondre au cahier des charges)
        $tasksById = [];
        $tree = [];

        foreach ($allTasks as $task) {
            $task['subtasks'] = [];
            $task['files'] = [];
            $task['poles'] = self::getAssociatedPoles($task['id']);
            $tasksById[$task['id']] = $task;
        }

        foreach ($tasksById as $id => &$task) {
            if ($task['parent_id'] === null) {
                // Tâche principale
                $tree[$id] = &$task;
            } else {
                // Sous-tâche
                if (isset($tasksById[$task['parent_id']])) {
                    $tasksById[$task['parent_id']]['subtasks'][] = &$task;
                } else {
                    // Au cas où le parent n'existe plus, on la met à la racine
                    $tree[$id] = &$task;
                }
            }
        }

        return array_values($tree);
    }

    /**
     * Met à jour le statut d'une tâche.
     * 
     * @param int $id
     * @param string $status ('todo', 'doing', 'done')
     * @return bool
     */
    public static function updateStatus(int $id, string $status): bool {
        if (!in_array($status, ['todo', 'doing', 'done'])) {
            return false;
        }
        
        $db = DB::getInstance();
        $stmt = $db->prepare("UPDATE tasks SET status = :status WHERE id = :id");
        return $stmt->execute(['status' => $status, 'id' => $id]);
    }

    /**
     * Vérifie si toutes les sous-tâches (étapes) d'une tâche mère sont accomplies.
     * Si c'est le cas, marque automatiquement la tâche mère comme complétée ('done').
     * 
     * @param int $parentId Identifiant de la tâche mère
     * @return array|null Détails de la tâche mère mise à jour, ou null si non modifiée
     */
    public static function checkAndUpdateParentCompletion(int $parentId): ?array {
        $db = DB::getInstance();
        
        $parent = self::findById($parentId);
        if (!$parent) {
            return null;
        }

        // Récupérer toutes les sous-tâches de ce parent
        $stmt = $db->prepare("SELECT id, status FROM tasks WHERE parent_id = :parent_id");
        $stmt->execute(['parent_id' => $parentId]);
        $subtasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // S'il n'y a aucune sous-tâche, rien à faire
        if (empty($subtasks)) {
            return null;
        }

        // Vérifier si toutes les sous-tâches sont complétées ('done')
        $allDone = true;
        foreach ($subtasks as $sub) {
            if ($sub['status'] !== 'done') {
                $allDone = false;
                break;
            }
        }

        // Si toutes les étapes sont accomplies et que le parent n'est pas déjà 'done'
        if ($allDone && $parent['status'] !== 'done') {
            self::updateStatus($parentId, 'done');
            return [
                'parent_id'  => $parentId,
                'old_status' => $parent['status'],
                'new_status' => 'done',
                'title'      => $parent['title']
            ];
        }

        return null;
    }

    /**
     * Met à jour les détails d'une tâche (ou sous-tâche).
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public static function update(int $id, array $data): bool {
        $db = DB::getInstance();
        $db->beginTransaction();
        try {
            $fields = [
                'title = :title',
                'description = :description',
                'due_date = :due_date',
                'assigned_to = :assigned_to',
                'remark = :remark'
            ];
            
            $params = [
                'title'       => $data['title'],
                'description' => $data['description'] ?? null,
                'due_date'    => $data['due_date'],
                'assigned_to' => $data['assigned_to'] ?? null,
                'remark'      => $data['remark'] ?? null,
                'id'          => $id
            ];

            // Mettre à jour admin_remark uniquement si l'information est passée (ex: par un Admin)
            if (array_key_exists('admin_remark', $data)) {
                $fields[] = 'admin_remark = :admin_remark';
                $params['admin_remark'] = $data['admin_remark'];
            }

            $sql = "UPDATE tasks SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            // Mise à jour des pôles associés
            $stmtDelete = $db->prepare("DELETE FROM task_poles WHERE task_id = :task_id");
            $stmtDelete->execute(['task_id' => $id]);

            if (isset($data['poles']) && is_array($data['poles'])) {
                $stmtInsert = $db->prepare("INSERT INTO task_poles (task_id, pole_id) VALUES (:task_id, :pole_id)");
                foreach ($data['poles'] as $poleId) {
                    $stmtInsert->execute([
                        'task_id' => $id,
                        'pole_id' => (int)$poleId
                    ]);
                }
            }

            $db->commit();
            return true;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function getAssociatedFiles(int $taskId): array {
        return [];
    }

    /**
     * Récupère les pôles associés à une tâche spécifique.
     * 
     * @param int $taskId
     * @return array
     */
    public static function getAssociatedPoles(int $taskId): array {
        $db = DB::getInstance();
        $stmt = $db->prepare("
            SELECT p.id, p.name
            FROM poles p
            JOIN task_poles tp ON p.id = tp.pole_id
            WHERE tp.task_id = :task_id
            ORDER BY p.name ASC
        ");
        $stmt->execute(['task_id' => $taskId]);
        return $stmt->fetchAll();
    }

    /**
     * Supprime une tâche de la base de données (les sous-tâches et fichiers seront supprimés en cascade).
     * 
     * @param int $id
     * @return bool
     */
    public static function delete(int $id): bool {
        $db = DB::getInstance();
        $stmt = $db->prepare("DELETE FROM tasks WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
