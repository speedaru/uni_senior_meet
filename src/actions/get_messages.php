<?php
/**
 * API de lecture des messages du chat (AJAX Polling)
 * Retourne les 30 derniers messages au format JSON.
 * Paramètres GET : dest_id (0 pour Salon Général, >0 pour privé) et last_id (ID du dernier message connu).
 * Les messages sont triés par date croissante et filtrés par id > last_id.
 * Utilise bindValue avec PDO::PARAM_INT pour éviter les bugs de type.
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../pages/chat.php');

$current_user = (int)$_SESSION['id_user'];
$dest_id      = isset($_GET['dest_id']) ? (int)$_GET['dest_id'] : 0;
$last_id      = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;

try {
    if ($dest_id === 0) {
        // Salon Général : messages publics (id_destinataire IS NULL)
        $stmt = $pdo->prepare('
            SELECT m.id_message, m.id_expediteur, m.contenu, m.date_envoi, m.type_message,
                   u.pseudo, u.avatar
            FROM message_chat m
            JOIN utilisateur u ON m.id_expediteur = u.id_user
            WHERE m.id_destinataire IS NULL
              AND m.id_message > :last_id
            ORDER BY m.date_envoi ASC
            LIMIT 30
        ');
        $stmt->bindValue(':last_id', $last_id, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        // Conversation privée entre l'utilisateur connecté et le destinataire
        $stmt = $pdo->prepare('
            SELECT m.id_message, m.id_expediteur, m.contenu, m.date_envoi, m.type_message,
                   u.pseudo, u.avatar
            FROM message_chat m
            JOIN utilisateur u ON m.id_expediteur = u.id_user
            WHERE (m.id_expediteur = :me AND m.id_destinataire = :dest)
               OR (m.id_expediteur = :dest AND m.id_destinataire = :me)
              AND m.id_message > :last_id
            ORDER BY m.date_envoi ASC
            LIMIT 30
        ');
        $stmt->bindValue(':me', $current_user, PDO::PARAM_INT);
        $stmt->bindValue(':dest', $dest_id, PDO::PARAM_INT);
        $stmt->bindValue(':last_id', $last_id, PDO::PARAM_INT);
        $stmt->execute();
    }

    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($messages);
} catch (PDOException $e) {
    error_log('Erreur get_messages : ' . $e->getMessage());
    echo json_encode([]);
}
exit;
