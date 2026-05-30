<?php
/**
 * Action : Supprimer un message du chat (propre message)
 * Reçoit une requête POST avec id_message.
 * Seul l'expéditeur peut supprimer son propre message.
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../pages/chat.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$id_user    = (int)$_SESSION['id_user'];
$id_message = isset($_POST['id_message']) ? (int)$_POST['id_message'] : 0;

if ($id_message <= 0) {
    echo json_encode(['success' => false, 'message' => 'Identifiant de message invalide.']);
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM message_chat WHERE id_message = :id_msg AND id_expediteur = :id_user');
    $stmt->execute([':id_msg' => $id_message, ':id_user' => $id_user]);

    if ($stmt->rowCount() === 0) {
        // Aucune ligne supprimée : soit le message n'existe pas, soit il n'appartient pas à l'utilisateur
        echo json_encode(['success' => false, 'message' => 'Message introuvable ou non autorisé.']);
        exit;
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log('Erreur supprimer_message : ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur technique lors de la suppression.']);
}
exit;
