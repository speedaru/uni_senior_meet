<?php
/**
 * API de lecture des messages du chat (AJAX Polling)
 * Retourne les 30 derniers messages au format JSON.
 * Paramètre GET dest_id : 0 pour le Salon Général, >0 pour une conversation privée.
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../pages/chat.php');

$current_user = (int)$_SESSION['id_user'];
$dest_id      = isset($_GET['dest_id']) ? (int)$_GET['dest_id'] : 0;

try {
    if ($dest_id === 0) {
        // Salon Général : messages publics (id_destinataire IS NULL)
        $stmt = $pdo->prepare('
            SELECT m.id_message, m.contenu, m.date_envoi, m.type_message,
                   u.pseudo, u.avatar
            FROM message_chat m
            JOIN utilisateur u ON m.id_expediteur = u.id_user
            WHERE m.id_destinataire IS NULL
            ORDER BY m.date_envoi DESC
            LIMIT 30
        ');
        $stmt->execute();
    } else {
        // Conversation privée entre l'utilisateur connecté et le destinataire
        $stmt = $pdo->prepare('
            SELECT m.id_message, m.contenu, m.date_envoi, m.type_message,
                   u.pseudo, u.avatar
            FROM message_chat m
            JOIN utilisateur u ON m.id_expediteur = u.id_user
            WHERE (m.id_expediteur = :me AND m.id_destinataire = :dest)
               OR (m.id_expediteur = :dest AND m.id_destinataire = :me)
            ORDER BY m.date_envoi DESC
            LIMIT 30
        ');
        $stmt->execute([':me' => $current_user, ':dest' => $dest_id]);
    }

    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Inverser l'ordre pour avoir les plus anciens en premier
    $messages = array_reverse($messages);

    echo json_encode($messages);
} catch (PDOException $e) {
    error_log('Erreur get_messages : ' . $e->getMessage());
    echo json_encode([]);
}
exit;
