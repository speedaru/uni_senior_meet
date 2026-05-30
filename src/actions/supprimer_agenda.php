<?php
/**
 * Action : Supprimer un événement privé de l'agenda
 * Reçoit une requête POST avec id_evt_prive et redirige vers la page agenda.
 * Si la requête est AJAX (X-Requested-With: XMLHttpRequest), retourne du JSON.
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../pages/agenda.php');

$is_ajax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($is_ajax) {
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
        exit;
    }
    header('Location: ../pages/agenda.php?message=Méthode non autorisée&type=danger');
    exit;
}

$id_user = (int)$_SESSION['id_user'];
$id_evt_prive = isset($_POST['id_evt_prive']) ? (int)$_POST['id_evt_prive'] : 0;

if ($id_evt_prive <= 0) {
    if ($is_ajax) {
        echo json_encode(['success' => false, 'message' => 'Identifiant invalide.']);
        exit;
    }
    header('Location: ../pages/agenda.php?message=Identifiant invalide&type=danger');
    exit;
}

try {
    // Vérifier que l'événement appartient bien à l'utilisateur connecté
    $stmt_check = $pdo->prepare('SELECT id_evt_prive FROM evenement_prive WHERE id_evt_prive = :id AND id_user = :user');
    $stmt_check->execute([':id' => $id_evt_prive, ':user' => $id_user]);
    if (!$stmt_check->fetch()) {
        if ($is_ajax) {
            echo json_encode(['success' => false, 'message' => 'Événement introuvable ou non autorisé.']);
            exit;
        }
        header('Location: ../pages/agenda.php?message=Événement introuvable ou non autorisé&type=danger');
        exit;
    }

    $stmt_delete = $pdo->prepare('DELETE FROM evenement_prive WHERE id_evt_prive = :id AND id_user = :user');
    $stmt_delete->execute([':id' => $id_evt_prive, ':user' => $id_user]);

    $message = 'Événement supprimé avec succès.';
    $type = 'success';
} catch (PDOException $e) {
    error_log('Erreur suppression agenda : ' . $e->getMessage());
    $message = 'Erreur technique lors de la suppression.';
    $type = 'danger';
}

if ($is_ajax) {
    echo json_encode(['success' => ($type === 'success'), 'message' => $message]);
    exit;
}

header('Location: ../pages/agenda.php?message=' . urlencode($message) . '&type=' . urlencode($type));
exit;
