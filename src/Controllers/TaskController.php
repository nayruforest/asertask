<?php
namespace Src\Controllers;

use Src\Models\Task;
use Src\Models\User;
use Src\Models\Event;
use Src\Services\MailService;

class TaskController {
    /**
     * Traite la création d'une tâche ou d'une sous-tâche avec téléversement de fichier éventuel.
     * Réservé aux Administrateurs et Vice-Présidents (role_id <= 2).
     * 
     * @param array $request Données de $_POST.
     * @param array|null $fileData Données du fichier $_FILES['attachment'] ?? null.
     * @return array
     */
    public function create(array $request, ?array $fileData = null): array {
        // 1. Vérification des privilèges (Admin ou Vice-Président requis)
        if (!AuthController::requireRole(2)) {
            header('HTTP/1.1 403 Forbidden');
            return ['success' => false, 'message' => 'Accès refusé. Rôle Administrateur ou Vice-Président requis.'];
        }

        // 2. Validation du token CSRF
        if (!AuthController::validateCSRF($request['csrf_token'] ?? null)) {
            header('HTTP/1.1 400 Bad Request');
            return ['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.'];
        }

        // 3. Validation et nettoyage des données de la tâche
        $eventId = (int)($request['event_id'] ?? 0);
        $parentId = !empty($request['parent_id']) ? (int)$request['parent_id'] : null;
        $title = trim($request['title'] ?? '');
        $description = trim($request['description'] ?? '');
        $dueDate = $request['due_date'] ?? '';
        $assignedTo = !empty($request['assigned_to']) ? (int)$request['assigned_to'] : null;
        $status = $request['status'] ?? 'todo';
        $remark = trim($request['remark'] ?? '');
        $adminRemark = '';
        if ($_SESSION['user_role_id'] <= 1) {
            $adminRemark = trim($request['admin_remark'] ?? '');
        }
        $poles = isset($request['poles']) && is_array($request['poles']) ? array_map('intval', $request['poles']) : [];

        if ($eventId <= 0) {
            return ['success' => false, 'message' => 'Identifiant d\'événement invalide.'];
        }

        if (empty($title)) {
            return ['success' => false, 'message' => 'Le titre de la tâche est obligatoire.'];
        }

        if (empty($dueDate)) {
            return ['success' => false, 'message' => 'La date d\'échéance est obligatoire.'];
        }

        if (!in_array($status, ['todo', 'doing', 'done'])) {
            $status = 'todo';
        }

        // Vérification de l'existence du parent s'il y a lieu
        if ($parentId !== null) {
            $parentTask = Task::findById($parentId);
            if (!$parentTask) {
                return ['success' => false, 'message' => 'La tâche parente spécifiée n\'existe pas.'];
            }
            // Limitation stricte à 2 niveaux (une sous-tâche ne peut pas avoir de parent si le parent a déjà un parent)
            if ($parentTask['parent_id'] !== null) {
                return ['success' => false, 'message' => 'Création impossible : l\'application est limitée à deux niveaux de tâches.'];
            }
        }

        try {
            // 4. Insertion de la tâche en base de données
            // (nécessaire pour obtenir l'ID de la tâche auquel lier le fichier)
            $taskId = Task::create([
                'event_id'     => $eventId,
                'parent_id'    => $parentId,
                'title'        => $title,
                'description'  => $description,
                'due_date'     => $dueDate,
                'status'       => $status,
                'assigned_to'  => $assignedTo,
                'remark'       => $remark,
                'admin_remark' => $adminRemark,
                'poles'        => $poles
            ]);

            // Notification email si la tâche est assignée à un membre
            if (!empty($assignedTo)) {
                try {
                    $assignee = User::findById((int)$assignedTo);
                    if ($assignee && !empty($assignee['email'])) {
                        $event = Event::findById($eventId);
                        $eventName = $event ? $event['title'] : 'Événement';
                        $assignedByName = $_SESSION['user_name'] ?? 'Un responsable';
                        $mailErr = null;
                        MailService::sendTaskAssigned(
                            $assignee['email'],
                            $assignee['name'],
                            $title,
                            $description,
                            $dueDate,
                            $eventName,
                            $eventId,
                            $assignedByName,
                            $mailErr
                        );
                        if ($mailErr) {
                            error_log("Erreur envoi mail tâche: " . $mailErr);
                        }
                    }
                } catch (\Throwable $mEx) {
                    error_log("Notification mail tâche non envoyée: " . $mEx->getMessage());
                }
            }

            return [
                'success' => true,
                'message' => 'Tâche créée avec succès.',
                'task_id' => $taskId,
                'file' => null
            ];

        } catch (\Exception $e) {
            error_log("Erreur dans la création de la tâche/upload : " . $e->getMessage());
            return [
                'success' => false, 
                'message' => 'Erreur lors de la création de la tâche : ' . $e->getMessage()
            ];
        }
    }

    /**
     * Traite la modification d'une tâche ou d'une sous-tâche avec téléversement de fichier éventuel.
     * Réservé aux Administrateurs et Vice-Présidents (role_id <= 2).
     * 
     * @param array $request Données de $_POST.
     * @param array|null $fileData Données du fichier $_FILES['attachment'] ?? null.
     * @return array
     */
    public function update(array $request, ?array $fileData = null): array {
        // 1. Vérification des privilèges (Admin ou Vice-Président requis)
        if (!AuthController::requireRole(2)) {
            header('HTTP/1.1 403 Forbidden');
            return ['success' => false, 'message' => 'Accès refusé. Rôle Administrateur ou Vice-Président requis.'];
        }

        // 2. Validation du token CSRF
        if (!AuthController::validateCSRF($request['csrf_token'] ?? null)) {
            header('HTTP/1.1 400 Bad Request');
            return ['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.'];
        }

        // 3. Validation et nettoyage des données de la tâche
        $taskId = (int)($request['id'] ?? 0);
        $title = trim($request['title'] ?? '');
        $description = trim($request['description'] ?? '');
        $dueDate = $request['due_date'] ?? '';
        $assignedTo = !empty($request['assigned_to']) ? (int)$request['assigned_to'] : null;
        $remark = trim($request['remark'] ?? '');
        $poles = isset($request['poles']) && is_array($request['poles']) ? array_map('intval', $request['poles']) : [];

        if ($taskId <= 0) {
            return ['success' => false, 'message' => 'Identifiant de tâche invalide.'];
        }

        if (empty($title)) {
            return ['success' => false, 'message' => 'Le titre de la tâche est obligatoire.'];
        }

        if (empty($dueDate)) {
            return ['success' => false, 'message' => 'La date d\'échéance est obligatoire.'];
        }

        $existingTask = Task::findById($taskId);
        if (!$existingTask) {
            return ['success' => false, 'message' => 'La tâche spécifiée n\'existe pas.'];
        }

        try {
            // 4. Mise à jour de la tâche en base de données
            $updateData = [
                'title'       => $title,
                'description' => $description,
                'due_date'    => $dueDate,
                'assigned_to' => $assignedTo,
                'remark'      => $remark,
                'poles'       => $poles
            ];

            if ($_SESSION['user_role_id'] <= 1) {
                $updateData['admin_remark'] = trim($request['admin_remark'] ?? '');
            }

            Task::update($taskId, $updateData);

            // Notification email si une nouvelle personne est assignée à la tâche
            if (!empty($assignedTo) && $assignedTo != ($existingTask['assigned_to'] ?? null)) {
                try {
                    $assignee = User::findById((int)$assignedTo);
                    if ($assignee && !empty($assignee['email'])) {
                        $eventId = (int)$existingTask['event_id'];
                        $event = Event::findById($eventId);
                        $eventName = $event ? $event['title'] : 'Événement';
                        $assignedByName = $_SESSION['user_name'] ?? 'Un responsable';
                        $mailErr = null;
                        MailService::sendTaskAssigned(
                            $assignee['email'],
                            $assignee['name'],
                            $title,
                            $description,
                            $dueDate,
                            $eventName,
                            $eventId,
                            $assignedByName,
                            $mailErr
                        );
                        if ($mailErr) {
                            error_log("Erreur lors de l'envoi de notification de réattribution de tâche : " . $mailErr);
                        }
                    }
                } catch (\Throwable $mEx) {
                    error_log("Notification de réattribution non envoyée : " . $mEx->getMessage());
                }
            }

            return [
                'success' => true,
                'message' => 'Tâche modifiée avec succès.',
                'task_id' => $taskId,
                'file' => null
            ];

        } catch (\Exception $e) {
            error_log("Erreur dans la modification de la tâche/upload : " . $e->getMessage());
            return [
                'success' => false, 
                'message' => 'Erreur lors de la modification de la tâche : ' . $e->getMessage()
            ];
        }
    }

    /**
     * Permet à tout Chargé de mission ou Vice-Président de modifier le statut d'une tâche.
     * 
     * @param array $request Données de $_POST (task_id, status, csrf_token).
     * @return array
     */
    public function updateTaskStatus(array $request): array {
        if (!AuthController::isLoggedIn()) {
            header('HTTP/1.1 401 Unauthorized');
            return ['success' => false, 'message' => 'Vous devez être connecté.'];
        }

        if (!AuthController::validateCSRF($request['csrf_token'] ?? null)) {
            header('HTTP/1.1 400 Bad Request');
            return ['success' => false, 'message' => 'Jeton CSRF invalide.'];
        }

        $taskId = (int)($request['task_id'] ?? 0);
        $status = $request['status'] ?? '';

        if ($taskId <= 0 || !in_array($status, ['todo', 'doing', 'done'])) {
            return ['success' => false, 'message' => 'Données de requête invalides.'];
        }

        try {
            $task = Task::findById($taskId);
            if (!$task) {
                return ['success' => false, 'message' => 'Tâche introuvable.'];
            }

            $success = Task::updateStatus($taskId, $status);
            if ($success) {
                $parentUpdate = null;
                // Si la tâche mise à jour est une sous-tâche (a un parent_id)
                if (!empty($task['parent_id'])) {
                    $parentUpdate = Task::checkAndUpdateParentCompletion((int)$task['parent_id']);
                }

                $response = [
                    'success' => true,
                    'message' => 'Statut de la tâche mis à jour avec succès.'
                ];

                if ($parentUpdate) {
                    $response['parent_updated'] = true;
                    $response['parent_id'] = $parentUpdate['parent_id'];
                    $response['parent_status'] = $parentUpdate['new_status'];
                    $response['parent_title'] = $parentUpdate['title'];
                    $response['message'] = "Statut mis à jour. Toutes les étapes étant accomplies, la tâche mère \"{$parentUpdate['title']}\" a été automatiquement marquée comme terminée !";
                }

                return $response;
            }
            return ['success' => false, 'message' => 'Impossible de mettre à jour le statut de la tâche.'];
        } catch (\Exception $e) {
            error_log("Erreur de mise à jour du statut : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur de base de données.'];
        }
    }

    /**
     * Supprime une tâche (et ses sous-tâches en cascade).
     * Réservé aux Administrateurs et Vice-Présidents (role_id <= 2).
     * 
     * @param array $request Données de $_POST.
     * @return array
     */
    public function delete(array $request): array {
        if (!AuthController::requireRole(2)) {
            header('HTTP/1.1 403 Forbidden');
            return ['success' => false, 'message' => 'Accès refusé. Rôle Administrateur ou Vice-Président requis.'];
        }

        if (!AuthController::validateCSRF($request['csrf_token'] ?? null)) {
            header('HTTP/1.1 400 Bad Request');
            return ['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.'];
        }

        $taskId = (int)($request['task_id'] ?? 0);
        if ($taskId <= 0) {
            return ['success' => false, 'message' => 'Identifiant de tâche invalide.'];
        }

        try {
            $task = Task::findById($taskId);
            $parentId = ($task && !empty($task['parent_id'])) ? (int)$task['parent_id'] : null;

            $success = Task::delete($taskId);
            if ($success) {
                if ($parentId !== null) {
                    Task::checkAndUpdateParentCompletion($parentId);
                }
                return ['success' => true, 'message' => 'Tâche supprimée avec succès.'];
            }
            return ['success' => false, 'message' => 'Impossible de supprimer la tâche.'];
        } catch (\Exception $e) {
            error_log("Erreur lors de la suppression de la tâche : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur de base de données lors de la suppression.'];
        }
    }
}
