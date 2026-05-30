<?php
/**
 * Page Agenda Privé de l'adhérent
 * Affiche le formulaire d'ajout et la liste des événements.
 * Les actions (ajout/suppression) sont déléguées aux scripts dans actions/.
 */

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth_functions.php';

// Sécurisation de la page
require_login('../auth/login.php');

$id_user = (int)$_SESSION['id_user'];

// --- Récupération des messages de retour (via GET) ---
$message = isset($_GET['message']) ? $_GET['message'] : null;
$type    = isset($_GET['type']) ? $_GET['type'] : 'info';

// --- Récupération des événements privés de l'utilisateur ---
$stmt_events = $pdo->prepare('SELECT id_evt_prive, titre, date_heure, type_evt_prive FROM evenement_prive WHERE id_user = :id_user ORDER BY date_heure ASC');
$stmt_events->execute([':id_user' => $id_user]);
$events = $stmt_events->fetchAll(PDO::FETCH_ASSOC);
?>

<section>
    <h1>Mon Agenda Privé</h1>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo h($type); ?>"><?php echo h($message); ?></div>
    <?php endif; ?>

    <div class="grid">
        <!-- Colonne de gauche : Formulaire d'ajout -->
        <article>
            <h2>Ajouter un rappel</h2>
            <form method="post" action="../actions/ajouter_agenda.php">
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
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $evt):
                            $id_evt    = (int)$evt['id_evt_prive'];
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
                            <td>
                                <form method="post" action="../actions/supprimer_agenda.php" style="display:inline;">
                                    <input type="hidden" name="id_evt_prive" value="<?php echo $id_evt; ?>">
                                    <button type="submit" class="secondary" onclick="return confirm('Supprimer cet événement ?');">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </article>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
