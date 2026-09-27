<?php
namespace Src\Models;

use Src\Database\DB;
use PDO;

class Event {
    /**
     * Crée un nouvel événement en base de données.
     * 
     * @param array $data Données de l'événement.
     * @return int Identifiant de l'événement créé.
     */
    public static function create(array $data): int {
        $db = DB::getInstance();
        $stmt = $db->prepare("
            INSERT INTO events (title, description, start_date, end_date, budget, is_restricted, created_by)
            VALUES (:title, :description, :start_date, :end_date, :budget, :is_restricted, :created_by)
        ");
        
        $stmt->execute([
            'title'         => $data['title'],
            'description'   => $data['description'] ?? null,
            'start_date'    => $data['start_date'],
            'end_date'      => $data['end_date'],
            'budget'        => $data['budget'] ?? 0.00,
            'is_restricted' => $data['is_restricted'] ?? 0,
            'created_by'    => $data['created_by']
        ]);

        return (int)$db->lastInsertId();
    }

    /**
     * Récupère un événement par son ID.
     * 
     * @param int $id
     * @return array|null
     */
    public static function findById(int $id): ?array {
        $db = DB::getInstance();
        $stmt = $db->prepare("
            SELECT e.*, u.name as creator_name 
            FROM events e
            JOIN users u ON e.created_by = u.id
            WHERE e.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $event = $stmt->fetch();
        return $event ?: null;
    }

    /**
     * Récupère la liste de tous les événements autorisés pour un utilisateur avec le nombre de tâches associées.
     * 
     * @param int $userId
     * @param int $roleId
     * @param int|null $poleId
     * @return array
     */
    public static function getAll(int $userId, int $roleId, ?int $poleId): array {
        $db = DB::getInstance();
        
        // Un événement est visible si :
        // - il n'est pas restreint (is_restricted = 0)
        // - OU l'utilisateur est Admin (roleId = 1)
        // - OU l'utilisateur est le créateur de l'événement (created_by = userId)
        // - OU l'utilisateur appartient au bureau restreint (poleId IN (4, 7, 8))
        $stmt = $db->prepare("
            SELECT e.*, u.name as creator_name,
                   (SELECT COUNT(*) FROM tasks t WHERE t.event_id = e.id) as task_count
            FROM events e
            JOIN users u ON e.created_by = u.id
            WHERE e.is_restricted = 0
               OR :role_id <= 1
               OR e.created_by = :user_id
               OR :pole_id IN (4, 7, 8)
            ORDER BY e.start_date DESC
        ");
        
        $stmt->execute([
            'role_id' => $roleId,
            'user_id' => $userId,
            'pole_id' => $poleId
        ]);
        
        return $stmt->fetchAll();
    }

    /**
     * Supprime un événement par son identifiant unique.
     * 
     * @param int $id
     * @return bool
     */
    public static function delete(int $id): bool {
        $db = DB::getInstance();
        $stmt = $db->prepare("DELETE FROM events WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}

