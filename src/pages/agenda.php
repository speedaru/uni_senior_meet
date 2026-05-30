<?php
/**
 * Page Agenda Privé de l'adhérent
 * Affiche le formulaire d'ajout et la liste des événements.
 * Les actions (ajout/suppression) sont déléguées aux scripts dans actions/.
 * Utilise AJAX pour éviter le rechargement complet de la page.
 */

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth_functions.php';

// Sécurisation de la page
require_login('../auth/login.php');

$id_user = (int)$_SESSION['id_user'];

// --- Récupération des messages de retour (via GET) ---
$message = isset($_GET['message']) ? $_GET['message'] : null;
$type    = isset($_GET['type']) ? $_GET['type'] : 'info';

// --- Récupération initiale des événements privés de l'utilisateur ---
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
            <form id="form-add-event" method="post" action="../actions/ajouter_agenda.php">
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
            <div id="agenda-list">
                <?php if (empty($events)): ?>
                    <p id="empty-message">Aucun événement privé pour le moment.</p>
                <?php else: ?>
                    <table id="events-table">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Titre</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="events-tbody">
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
                            <tr data-id="<?php echo $id_evt; ?>">
                                <td><?php echo $emoji; ?></td>
                                <td><?php echo $titre_evt; ?></td>
                                <td><?php echo $date_fr; ?></td>
                                <td>
                                    <form class="form-delete-event" method="post" action="../actions/supprimer_agenda.php" style="display:inline;">
                                        <input type="hidden" name="id_evt_prive" value="<?php echo $id_evt; ?>">
                                        <button type="submit" class="secondary">Supprimer</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </article>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const addForm = document.getElementById('form-add-event');
    const agendaList = document.getElementById('agenda-list');

    // Fonction pour rafraîchir la liste via AJAX
    function refreshAgenda() {
        fetch('../actions/lister_agenda.php', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function (response) {
            if (!response.ok) throw new Error('Erreur réseau');
            return response.json();
        })
        .then(function (data) {
            if (!data.success) {
                console.error(data.message);
                return;
            }
            const events = data.events;
            let html = '';
            if (events.length === 0) {
                html = '<p id="empty-message">Aucun événement privé pour le moment.</p>';
            } else {
                html = '<table id="events-table">' +
                    '<thead><tr><th>Type</th><th>Titre</th><th>Date</th><th>Action</th></tr></thead>' +
                    '<tbody id="events-tbody">';
                events.forEach(function (evt) {
                    const id = evt.id_evt_prive;
                    const titre = escapeHtml(evt.titre);
                    const dateFr = formatDate(evt.date_heure);
                    const type = evt.type_evt_prive;
                    let emoji = '';
                    if (type === 'rdv') emoji = '🩺';
                    else if (type === 'anniversaire') emoji = '🎂';
                    else emoji = '📌';
                    html += '<tr data-id="' + id + '">' +
                        '<td>' + emoji + '</td>' +
                        '<td>' + titre + '</td>' +
                        '<td>' + dateFr + '</td>' +
                        '<td>' +
                            '<form class="form-delete-event" method="post" action="../actions/supprimer_agenda.php" style="display:inline;">' +
                                '<input type="hidden" name="id_evt_prive" value="' + id + '">' +
                                '<button type="submit" class="secondary">Supprimer</button>' +
                            '</form>' +
                        '</td>' +
                    '</tr>';
                });
                html += '</tbody></table>';
            }
            agendaList.innerHTML = html;
            // Réattacher les écouteurs sur les nouveaux formulaires de suppression
            attachDeleteListeners();
        })
        .catch(function (err) {
            console.error('Erreur refreshAgenda:', err);
        });
    }

    // Fonction utilitaire pour échapper le HTML
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    // Fonction utilitaire pour formater la date
    function formatDate(dateStr) {
        const d = new Date(dateStr);
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        const hours = String(d.getHours()).padStart(2, '0');
        const minutes = String(d.getMinutes()).padStart(2, '0');
        return day + '/' + month + '/' + year + ' ' + hours + ':' + minutes;
    }

    // Attacher les écouteurs sur les formulaires de suppression
    function attachDeleteListeners() {
        const deleteForms = document.querySelectorAll('.form-delete-event');
        deleteForms.forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!confirm('Supprimer cet événement ?')) {
                    return;
                }
                const formData = new FormData(form);
                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                .then(function (response) {
                    if (!response.ok) throw new Error('Erreur réseau');
                    return response.json();
                })
                .then(function (data) {
                    if (data.success) {
                        refreshAgenda();
                    } else {
                        alert(data.message || 'Erreur lors de la suppression.');
                    }
                })
                .catch(function (err) {
                    console.error(err);
                    alert('Erreur de connexion.');
                });
            });
        });
    }

    // Écouteur pour le formulaire d'ajout
    addForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(addForm);
        fetch(addForm.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(function (response) {
            if (!response.ok) throw new Error('Erreur réseau');
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                // Réinitialiser le formulaire
                addForm.reset();
                refreshAgenda();
            } else {
                alert(data.message || 'Erreur lors de l\'ajout.');
            }
        })
        .catch(function (err) {
            console.error(err);
            alert('Erreur de connexion.');
        });
    });

    // Attacher les écouteurs initiaux
    attachDeleteListeners();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
