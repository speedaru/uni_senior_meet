<?php
/**
 * Contrôleur d'inscription à un événement public
 * Reçoit une requête POST asynchrone (fetch) et renvoie du JSON.
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth_functions.php';

// Seuls les utilisateurs connectés peuvent s'inscrire
require_login('../pages/evenements.php');

// Seulement les requêtes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// Récupération des paramètres
$id_evenement = isset($_POST['id_evenement']) ? (int)$_POST['id_evenement'] : 0;
$id_user      = (int)$_SESSION['id_user'];

if ($id_evenement <= 0) {
    echo json_encode(['success' => false, 'message' => 'Identifiant d\'événement invalide.']);
    exit;
}

try {
    // Vérifier si l'utilisateur est déjà inscrit
    $stmt_check = $pdo->prepare('SELECT 1 FROM participer WHERE id_user = :id_user AND id_evenement = :id_evenement');
    $stmt_check->execute([':id_user' => $id_user, ':id_evenement' => $id_evenement]);

    if ($stmt_check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Vous êtes déjà inscrit à cet événement.']);
        exit;
    }

    // Insérer l'inscription
    $stmt_insert = $pdo->prepare('INSERT INTO participer (id_user, id_evenement) VALUES (:id_user, :id_evenement)');
    $stmt_insert->execute([':id_user' => $id_user, ':id_evenement' => $id_evenement]);

    echo json_encode(['success' => true, 'message' => 'Inscription validée !']);
} catch (PDOException $e) {
    // En environnement de production, ne pas exposer les détails de l'erreur
    error_log('Erreur inscription_evt : ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur technique lors de l\'inscription.']);
}
