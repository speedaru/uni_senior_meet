<?php
/**
 * API d'envoi de message (AJAX)
 * Reçoit une requête POST et insère le message dans la table message_chat.
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../pages/chat.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$id_expediteur = (int)$_SESSION['id_user'];
$contenu       = trim($_POST['contenu'] ?? '');
$type_message  = $_POST['type_message'] ?? 'standard';
$id_destinataire = isset($_POST['id_destinataire']) ? (int)$_POST['id_destinataire'] : 0;

// Validation du type de message
$types_valides = ['standard', 'anniversaire', 'fetes'];
if (!in_array($type_message, $types_valides)) {
    $type_message = 'standard';
}

if (empty($contenu)) {
    echo json_encode(['success' => false, 'message' => 'Le message ne peut pas être vide.']);
    exit;
}

if ($id_destinataire <= 0 || $id_destinataire === $id_expediteur) {
    echo json_encode(['success' => false, 'message' => 'Destinataire invalide.']);
    exit;
}

try {
    $stmt = $pdo->prepare('
        INSERT INTO message_chat (id_expediteur, id_destinataire, contenu, type_message)
        VALUES (:id_expediteur, :id_destinataire, :contenu, :type_message)
    ');
    $stmt->execute([
        ':id_expediteur'  => $id_expediteur,
        ':id_destinataire'=> $id_destinataire,
        ':contenu'        => $contenu,
        ':type_message'   => $type_message,
    ]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log('Erreur send_message : ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur technique lors de l\'envoi.']);
}
exit;
