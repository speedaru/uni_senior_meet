<?php
/**
 * Page Agenda Privé de l'adhérent
 * Permet de consulter et d'ajouter des événements privés (RDV, anniversaires, etc.)
 */

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth_functions.php';

// Sécurisation de la page
require_login('../auth/login.php');

$id_user = (int)$_SESSION['id_user'];

// --- Traitement POST (Ajout d'un événement) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre       = trim($_POST['titre'] ?? '');
    $date_heure  = $_POST['date_heure'] ?? '';
    $type_evt    = $_POST['type_evt_prive'] ?? '';

    // Validation simple
    $types_valides = ['rdv', 'anniversaire', 'autre'];
    $erreur = null;

    if (empty($titre)) {
        $erreur = 'Le titre est obligatoire.';
    } elseif (empty($date_heure)) {
        $erreur = 'La date et l\'heure sont obligatoires.';
    } elseif (!in_array($type_evt, $types_valides)) {
        $erreur = 'Type d\'événement invalide.';
    }

    if ($erreur === null) {
        try {
            $stmt = $pdo->prepare('INSERT INTO evenement_prive (id_user, titre, date_heure, type_evt_prive) VALUES (:id_user, :titre, :date_heure, :type_evt_prive)');
            $stmt->execute([
                ':id_user'       => $id_user,
                ':titre'         => $titre,
                ':date_heure'    => $date_heure,
                ':type_evt_prive'=> $type_evt,
            ]);
            $succes = 'Événement ajouté avec succès.';
        } catch (PDOException $e) {
            error_log('Erreur agenda ajout : ' . $e->getMessage());
            $erreur = 'Erreur technique lors de l\'ajout.';
        }
    }
}

// --- Récupération des événements privés de l'utilisateur ---
$stmt_events = $pdo->prepare('SELECT id_evt_prive, titre, date_heure, type_evt_prive FROM evenement_prive WHERE id_user = :id_user ORDER BY date_heure ASC');
$stmt_events->execute([':id_user' => $id_user]);
$events = $stmt_events->fetchAll(PDO::FETCH_ASSOC);
?>

<section>
    <h1>Mon Agenda Privé</h1>

    <?php if (isset($succes)): ?>
        <div class="alert alert-success"><?php echo h($succes); ?></div>
    <?php endif; ?>
    <?php if (isset($erreur)): ?>
        <div class="alert alert-danger"><?php echo h($erreur); ?></div>
    <?php endif; ?>

    <div class="grid">
        <!-- Colonne de gauche : Formulaire d'ajout -->
        <article>
            <h2>Ajouter un rappel</h2>
            <form method="post" action="">
                <label for="titre">Titre du rappel</label>
                <input type="text" id="titre" name="titre" placeholder="Ex : Rendez-vous médecin" required>

                <label for="type_evt_prive">Type d'événement</label>
                <select id="type_evt_prive" name="type_evt_prive" required>
                    <option value="">-- Choisir --</option>
                    <option value="rdv">🩺 Rendez-vous</option>
                    <option value="anniversaire">🎂 Anniversaire</option>
                    <option value="autre">📌 Autre</option>
                </select>

                <label for="date_heure">Date et heure</label>
                <input type="datetime-local" id="date_heure" name="date_heure" required>

                <button type="submit">Ajouter</button>
            </form>
        </article>

        <!-- Colonne de droite : Liste des événements -->
        <article>
            <h2>Mes dates clés</h2>
            <?php if (empty($events)): ?>
                <p>Aucun événement privé pour le moment.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Titre</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $evt):
                            $titre_evt = h($evt['titre']);
                            $date_fr   = date('d/m/Y H:i', strtotime($evt['date_heure']));
                            $type_evt  = $evt['type_evt_prive'];
                            $emoji     = '';
                            if ($type_evt === 'rdv') {
                                $emoji = '🩺';
                            } elseif ($type_evt === 'anniversaire') {
                                $emoji = '🎂';
                            } else {
                                $emoji = '📌';
                            }
                        ?>
                        <tr>
                            <td><?php echo $emoji; ?></td>
                            <td><?php echo $titre_evt; ?></td>
                            <td><?php echo $date_fr; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </article>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
