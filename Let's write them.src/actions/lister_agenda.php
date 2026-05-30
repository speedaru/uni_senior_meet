<?php
/**
 * Action : Lister les événements privés de l'utilisateur connecté (JSON)
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../pages/agenda.php');

$id_user = (int)$_SESSION['id_user'];

try {
    $stmt = $pdo->prepare('SELECT id_evt_prive, titre, date_heure, type_evt_prive FROM evenement_prive WHERE id_user = :id_user ORDER BY date_heure ASC');
    $stmt->execute([':id_user' => $id_user]);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'events' => $events]);
} catch (PDOException $e) {
    error_log('Erreur lister agenda : ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur technique.']);
}
exit;
