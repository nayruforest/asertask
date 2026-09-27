<?php
namespace Src\Controllers;

use Src\Models\Event;

class EventController {
    /**
     * Traite la création d'un événement (réservé aux Administrateurs).
     * 
     * @param array $request Données issues de $_POST.
     * @return array
     */
    public function create(array $request): array {
        // 1. Vérification des privilèges (Administrateur requis)
        if (!AuthController::requireRole(1)) {
            header('HTTP/1.1 403 Forbidden');
            return ['success' => false, 'message' => 'Accès refusé. Rôle Administrateur requis.'];
        }

        // 2. Validation du token CSRF
        if (!AuthController::validateCSRF($request['csrf_token'] ?? null)) {
            header('HTTP/1.1 400 Bad Request');
            return ['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.'];
        }

        // 3. Validation et nettoyage des données d'entrée
        $title = trim($request['title'] ?? '');
        $description = trim($request['description'] ?? '');
        $startDate = $request['start_date'] ?? '';
        $endDate = $request['end_date'] ?? '';
        $budget = floatval($request['budget'] ?? 0.00);

        if (empty($title)) {
            return ['success' => false, 'message' => 'Le titre de l\'événement est obligatoire.'];
        }

        if (empty($startDate) || empty($endDate)) {
            return ['success' => false, 'message' => 'Les dates de début et de fin sont obligatoires.'];
        }

        // Vérification de la cohérence temporelle
        $startSec = strtotime($startDate);
        $endSec = strtotime($endDate);

        if (!$startSec || !$endSec) {
            return ['success' => false, 'message' => 'Format de date invalide.'];
        }

        if ($endSec <= $startSec) {
            return ['success' => false, 'message' => 'La date de fin doit être postérieure à la date de début.'];
        }

        if ($budget < 0) {
            return ['success' => false, 'message' => 'Le budget ne peut pas être négatif.'];
        }

        $isRestricted = isset($request['is_restricted']) && $request['is_restricted'] == 1 ? 1 : 0;

        try {
            // 4. Insertion en BDD
            $eventId = Event::create([
                'title'         => $title,
                'description'   => $description,
                'start_date'    => $startDate,
                'end_date'      => $endDate,
                'budget'        => $budget,
                'is_restricted' => $isRestricted,
                'created_by'    => $_SESSION['user_id']
            ]);

            return [
                'success' => true,
                'message' => 'Événement créé avec succès.',
                'event_id' => $eventId
            ];
        } catch (\Exception $e) {
            error_log("Erreur création événement : " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue lors de l\'enregistrement de l\'événement.'];
        }
    }

    /**
     * Récupère tous les événements autorisés.
     * 
     * @return array
     */
    public function listEvents(): array {
        if (!AuthController::isLoggedIn()) {
            return [];
        }
        $userId = (int)$_SESSION['user_id'];
        $roleId = (int)$_SESSION['user_role_id'];
        $poleId = isset($_SESSION['user_pole_id']) && $_SESSION['user_pole_id'] !== null ? (int)$_SESSION['user_pole_id'] : null;
        return Event::getAll($userId, $roleId, $poleId);
    }

    /**
     * Supprime un événement (réservé aux Administrateurs).
     * 
     * @param array $request Données issues de $_POST.
     * @return array
     */
    public function delete(array $request): array {
        // 1. Vérification des privilèges (Administrateur requis)
        if (!AuthController::requireRole(1)) {
            header('HTTP/1.1 403 Forbidden');
            return ['success' => false, 'message' => 'Accès refusé. Rôle Administrateur requis.'];
        }

        // 2. Validation du token CSRF
        if (!AuthController::validateCSRF($request['csrf_token'] ?? null)) {
            header('HTTP/1.1 400 Bad Request');
            return ['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.'];
        }

        $eventId = (int)($request['event_id'] ?? 0);
        if ($eventId <= 0) {
            return ['success' => false, 'message' => 'Identifiant d\'événement invalide.'];
        }

        try {
            $success = Event::delete($eventId);
            if ($success) {
                return ['success' => true, 'message' => 'Événement supprimé avec succès.'];
            }
            return ['success' => false, 'message' => 'Impossible de supprimer l\'événement.'];
        } catch (\Exception $e) {
            error_log("Erreur lors de la suppression de l'événement : " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue lors de la suppression de l\'événement.'];
        }
    }
}

