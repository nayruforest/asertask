<?php
namespace Src\Controllers;

use Src\Models\User;

class UserController {
    /**
     * Crée un utilisateur.
     * Accessible aux Admin (tous rôles) et Vice-Président (uniquement pour créer des chargés de mission).
     * 
     * @param array $request Données de $_POST
     * @return array
     */
    public function create(array $request): array {
        // 1. Vérification de l'authentification et du rôle minimum (Vice-Président requis)
        if (!AuthController::requireRole(2)) {
            header('HTTP/1.1 403 Forbidden');
            return ['success' => false, 'message' => 'Accès refusé. Administrateur ou Vice-Président requis.'];
        }

        // 2. Validation CSRF
        if (!AuthController::validateCSRF($request['csrf_token'] ?? null)) {
            header('HTTP/1.1 400 Bad Request');
            return ['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.'];
        }

        // 3. Validation des champs
        $name = trim($request['name'] ?? '');
        $email = filter_var(trim($request['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password = $request['password'] ?? '';
        $roleId = (int)($request['role_id'] ?? 3); // Par défaut chargé de mission
        $poleId = !empty($request['pole_id']) ? (int)$request['pole_id'] : null;

        if (empty($name)) {
            return ['success' => false, 'message' => 'Le nom complet est obligatoire.'];
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'L\'adresse email est invalide.'];
        }

        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Le mot de passe doit faire au moins 6 caractères.'];
        }

        // 4. Contrôle des privilèges de création de rôle
        // - Développeur (role_id = 0) peut tout créer (y compris d'autres Développeurs)
        // - Admin (role_id = 1) peut créer Admin, VP, CM (mais PAS Développeur)
        // - Vice-Président (role_id = 2) peut uniquement créer des Chargés de mission (role_id = 3) pour son propre pôle
        $currentUserRoleId = (int)$_SESSION['user_role_id'];

        if ($roleId === 0 && $currentUserRoleId !== 0) {
            return ['success' => false, 'message' => 'Seul un Développeur peut créer un compte avec le rôle Développeur.'];
        }

        if ($currentUserRoleId === 2) {
            if ($roleId !== 3) {
                return ['success' => false, 'message' => 'Un Vice-Président ne peut créer que des comptes Chargés de mission.'];
            }
            if (empty($_SESSION['user_pole_id'])) {
                return ['success' => false, 'message' => 'Un Vice-Président doit être affecté à un pôle pour pouvoir créer un utilisateur.'];
            }
            if ((int)$poleId !== (int)$_SESSION['user_pole_id']) {
                return ['success' => false, 'message' => 'Vous ne pouvez créer des utilisateurs que pour votre propre pôle.'];
            }
        }


        // Validation du rôle existant
        if (!in_array($roleId, [0, 1, 2, 3])) {
            return ['success' => false, 'message' => 'Rôle spécifié invalide.'];
        }

        // 5. Vérification si l'email existe déjà
        if (User::existsEmail($email)) {
            return ['success' => false, 'message' => 'Cette adresse email est déjà utilisée.'];
        }

        try {
            User::create([
                'name'     => $name,
                'email'    => $email,
                'password' => $password,
                'role_id'  => $roleId,
                'pole_id'  => $poleId
            ]);

            return ['success' => true, 'message' => 'Utilisateur créé avec succès.'];
        } catch (\Exception $e) {
            error_log("Erreur lors de la création de l'utilisateur : " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue lors de la création de l\'utilisateur.'];
        }
    }

    /**
     * Supprime un utilisateur.
     * Accessible aux Admin (tous rôles) et Vice-Président (uniquement pour supprimer des chargés de mission).
     * 
     * @param array $request Données de $_POST
     * @return array
     */
    public function delete(array $request): array {
        // 1. Vérification de l'authentification et du rôle minimum (Vice-Président requis)
        if (!AuthController::requireRole(2)) {
            header('HTTP/1.1 403 Forbidden');
            return ['success' => false, 'message' => 'Accès refusé. Administrateur ou Vice-Président requis.'];
        }

        // 2. Validation CSRF
        if (!AuthController::validateCSRF($request['csrf_token'] ?? null)) {
            header('HTTP/1.1 400 Bad Request');
            return ['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.'];
        }

        $userId = (int)($request['user_id'] ?? 0);
        if ($userId <= 0) {
            return ['success' => false, 'message' => 'Identifiant utilisateur invalide.'];
        }

        // Empêcher un utilisateur de se supprimer lui-même
        if ($userId === (int)$_SESSION['user_id']) {
            return ['success' => false, 'message' => 'Vous ne pouvez pas supprimer votre propre compte.'];
        }

        // Charger l'utilisateur à supprimer pour vérifier ses droits
        $userToDelete = User::findById($userId);
        if (!$userToDelete) {
            return ['success' => false, 'message' => 'Utilisateur introuvable.'];
        }

        // Vérification des droits de suppression :
        // - Seul un Développeur (role_id = 0) peut supprimer un Développeur
        // - Admin (role_id = 1) peut supprimer les comptes Administrateurs, VP et Chargés de mission, mais JAMAIS un Développeur
        // - Vice-Président (role_id = 2) peut uniquement supprimer des Chargés de mission (role_id = 3) de son propre pôle
        $currentUserRoleId = (int)$_SESSION['user_role_id'];

        if ((int)$userToDelete['role_id'] === 0 && $currentUserRoleId !== 0) {
            return ['success' => false, 'message' => 'Impossible de supprimer un compte Développeur. Privilèges insuffisants.'];
        }

        if ($currentUserRoleId === 2) {
            if ((int)$userToDelete['role_id'] !== 3) {
                return ['success' => false, 'message' => 'Un Vice-Président ne peut supprimer que des comptes Chargés de mission.'];
            }
            if (empty($_SESSION['user_pole_id'])) {
                return ['success' => false, 'message' => 'Un Vice-Président doit être affecté à un pôle pour pouvoir supprimer un utilisateur.'];
            }
            if ((int)$userToDelete['pole_id'] !== (int)$_SESSION['user_pole_id']) {
                return ['success' => false, 'message' => 'Vous ne pouvez supprimer que les utilisateurs de votre propre pôle.'];
            }
        }

        try {
            User::delete($userId);
            return ['success' => true, 'message' => 'Compte supprimé avec succès.'];
        } catch (\PDOException $e) {
            // Si une contrainte d'intégrité échoue (par exemple, auteur d'un événement ou d'un fichier téléversé)
            if ($e->getCode() === '23000' || strpos($e->getMessage(), '1451') !== false) {
                return ['success' => false, 'message' => 'Impossible de supprimer cet utilisateur car il a créé des événements ou téléversé des fichiers.'];
            }
            error_log("Erreur lors de la suppression de l'utilisateur : " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue lors de la suppression du compte.'];
        } catch (\Exception $e) {
            error_log("Erreur lors de la suppression de l'utilisateur : " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue lors de la suppression du compte.'];
        }
    }

    /**
     * Met à jour le pôle d'un utilisateur.
     * Accessible aux Admin (tous rôles) et Vice-Président (uniquement pour les chargés de mission).
     * 
     * @param array $request Données de $_POST
     * @return array
     */
    public function updatePole(array $request): array {
        // 1. Vérification de l'authentification et du rôle minimum (Vice-Président requis)
        if (!AuthController::requireRole(2)) {
            header('HTTP/1.1 403 Forbidden');
            return ['success' => false, 'message' => 'Accès refusé. Administrateur ou Vice-Président requis.'];
        }

        // 2. Validation CSRF
        if (!AuthController::validateCSRF($request['csrf_token'] ?? null)) {
            header('HTTP/1.1 400 Bad Request');
            return ['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.'];
        }

        $userId = (int)($request['user_id'] ?? 0);
        $poleId = !empty($request['pole_id']) ? (int)$request['pole_id'] : null;

        if ($userId <= 0) {
            return ['success' => false, 'message' => 'Identifiant utilisateur invalide.'];
        }

        // Charger l'utilisateur pour vérifier ses droits
        $userToUpdate = User::findById($userId);
        if (!$userToUpdate) {
            return ['success' => false, 'message' => 'Utilisateur introuvable.'];
        }

        // Vérification des droits :
        // - Seul un Développeur (role_id = 0) peut modifier le pôle d'un Développeur
        // - Développeur (role_id = 0) et Admin (role_id = 1) peuvent modifier les autres comptes
        // - Vice-Président (role_id = 2) peut uniquement modifier les pôles des Chargés de mission (role_id = 3) de son propre pôle
        $currentUserRoleId = (int)$_SESSION['user_role_id'];

        if ((int)$userToUpdate['role_id'] === 0 && $currentUserRoleId !== 0) {
            return ['success' => false, 'message' => 'Impossible de modifier le profil d\'un compte Développeur. Privilèges insuffisants.'];
        }

        if ($currentUserRoleId === 2) {
            if ((int)$userToUpdate['role_id'] !== 3) {
                return ['success' => false, 'message' => 'Un Vice-Président ne peut modifier que les pôles des Chargés de mission.'];
            }
            if (empty($_SESSION['user_pole_id'])) {
                return ['success' => false, 'message' => 'Un Vice-Président doit être affecté à un pôle pour pouvoir modifier un pôle.'];
            }
            if ((int)$userToUpdate['pole_id'] !== (int)$_SESSION['user_pole_id']) {
                return ['success' => false, 'message' => 'Vous ne pouvez modifier que les pôles des utilisateurs de votre propre pôle.'];
            }
            // Le nouveau pôle doit être soit le pôle du VP, soit nul (retrait du pôle)
            if ($poleId !== null && $poleId !== (int)$_SESSION['user_pole_id']) {
                return ['success' => false, 'message' => 'Vous ne pouvez affecter un utilisateur qu\'à votre propre pôle ou à aucun pôle.'];
            }
        }

        try {
            User::updatePole($userId, $poleId);
            return ['success' => true, 'message' => 'Pôle mis à jour avec succès.'];
        } catch (\Exception $e) {
            error_log("Erreur lors de la mise à jour du pôle de l'utilisateur : " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue lors de la mise à jour du pôle.'];
        }
    }

    /**
     * Permet à l'utilisateur de changer son mot de passe (première connexion).
     * 
     * @param array $request Données de $_POST
     * @return array
     */
    public function changePassword(array $request): array {
        // 1. Vérification de l'authentification
        if (!AuthController::isLoggedIn()) {
            header('HTTP/1.1 401 Unauthorized');
            return ['success' => false, 'message' => 'Non authentifié.'];
        }

        // 2. Validation CSRF
        if (!AuthController::validateCSRF($request['csrf_token'] ?? null)) {
            header('HTTP/1.1 400 Bad Request');
            return ['success' => false, 'message' => 'Jeton de sécurité CSRF invalide.'];
        }

        $newPassword = $request['new_password'] ?? '';
        $confirmPassword = $request['confirm_password'] ?? '';

        if (strlen($newPassword) < 6) {
            return ['success' => false, 'message' => 'Le nouveau mot de passe doit faire au moins 6 caractères.'];
        }

        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'message' => 'Les deux mots de passe ne correspondent pas.'];
        }

        $userId = (int)$_SESSION['user_id'];

        try {
            User::updatePassword($userId, $newPassword);
            $_SESSION['must_change_password'] = false;
            return ['success' => true, 'message' => 'Mot de passe mis à jour avec succès.'];
        } catch (\Exception $e) {
            error_log("Erreur lors de la mise à jour du mot de passe utilisateur : " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue lors de la mise à jour du mot de passe.'];
        }
    }
}


