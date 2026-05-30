<?php
/**
 * Action : Ajouter un événement privé dans l'agenda
 * Reçoit une requête POST et redirige vers la page agenda avec un message.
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
$titre       = trim($_POST['titre'] ?? '');
$date_heure  = $_POST['date_heure'] ?? '';
$type_evt    = $_POST['type_evt_prive'] ?? '';

$types_valides = ['rdv', 'anniversaire', 'autre'];
$erreur = null;

if (empty($titre)) {
    $erreur = 'Le titre est obligatoire.';
} elseif (empty($date_heure)) {
    $erreur = 'La date et l\'heure sont obligatoires.';
} elseif (!in_array($type_evt, $types_valides)) {
    $erreur = 'Type d\'événement invalide.';
}

if ($erreur !== null) {
    if ($is_ajax) {
        echo json_encode(['success' => false, 'message' => $erreur]);
        exit;
    }
    header('Location: ../pages/agenda.php?message=' . urlencode($erreur) . '&type=danger');
    exit;
}

try {
    $stmt = $pdo->prepare('INSERT INTO evenement_prive (id_user, titre, date_heure, type_evt_prive) VALUES (:id_user, :titre, :date_heure, :type_evt_prive)');
    $stmt->execute([
        ':id_user'       => $id_user,
        ':titre'         => $titre,
        ':date_heure'    => $date_heure,
        ':type_evt_prive'=> $type_evt,
    ]);
    $message = 'Événement ajouté avec succès.';
    $type = 'success';
} catch (PDOException $e) {
    error_log('Erreur ajout agenda : ' . $e->getMessage());
    $message = 'Erreur technique lors de l\'ajout.';
    $type = 'danger';
}

if ($is_ajax) {
    echo json_encode(['success' => ($type === 'success'), 'message' => $message]);
    exit;
}

header('Location: ../pages/agenda.php?message=' . urlencode($message) . '&type=' . urlencode($type));
exit;
