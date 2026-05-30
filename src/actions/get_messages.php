<?php
/**
 * API de lecture des messages du chat (AJAX Polling)
 * Retourne les 30 derniers messages au format JSON.
 * L'utilisateur connecté voit les messages qu'il a envoyés ou reçus.
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../pages/chat.php');

$current_user = (int)$_SESSION['id_user'];

try {
    $stmt = $pdo->prepare('
        SELECT m.id_message, m.contenu, m.date_envoi, m.type_message,
               u.pseudo, u.avatar,
               dest.pseudo AS destinataire_pseudo
        FROM message_chat m
        JOIN utilisateur u ON m.id_expediteur = u.id_user
        JOIN utilisateur dest ON m.id_destinataire = dest.id_user
        WHERE m.id_expediteur = :me OR m.id_destinataire = :me
        ORDER BY m.date_envoi DESC
        LIMIT 30
    ');
    $stmt->execute([':me' => $current_user]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Inverser l'ordre pour avoir les plus anciens en premier
    $messages = array_reverse($messages);

    echo json_encode($messages);
} catch (PDOException $e) {
    error_log('Erreur get_messages : ' . $e->getMessage());
    echo json_encode([]);
}
exit;
