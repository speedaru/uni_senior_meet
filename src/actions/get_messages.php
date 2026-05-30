<?php
/**
 * API de lecture des messages du chat (AJAX Polling)
 * Retourne les 30 derniers messages au format JSON.
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../pages/chat.php');

try {
    $stmt = $pdo->prepare('
        SELECT m.id_message, m.contenu, m.date_envoi, m.type_message,
               u.pseudo, u.avatar
        FROM message_chat m
        JOIN utilisateur u ON m.id_expediteur = u.id_user
        ORDER BY m.date_envoi DESC
        LIMIT 30
    ');
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Inverser l'ordre pour avoir les plus anciens en premier
    $messages = array_reverse($messages);

    echo json_encode($messages);
} catch (PDOException $e) {
    error_log('Erreur get_messages : ' . $e->getMessage());
    echo json_encode([]);
}
exit;
