<?php
/**
 * Page d'affichage des événements publics (calendrier des rencontres)
 * Permet aux seniors connectés de s'inscrire via AJAX.
 */

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth_functions.php';

// Sécurisation de la page
require_login('../auth/login.php');

$id_user = (int)$_SESSION['id_user'];

// Récupération de tous les événements publics triés par date
$stmt_events = $pdo->query('SELECT id_evenement, titre, description, date_heure_debut, type_evt FROM evenement_public ORDER BY date_heure_debut ASC');
$events = $stmt_events->fetchAll(PDO::FETCH_ASSOC);

// Récupération des événements auxquels l'utilisateur est déjà inscrit
$stmt_inscrit = $pdo->prepare('SELECT id_evenement FROM participer WHERE id_user = :id_user');
$stmt_inscrit->execute([':id_user' => $id_user]);
$inscrits = $stmt_inscrit->fetchAll(PDO::FETCH_COLUMN, 0); // tableau d'id_evenement
?>

<section>
    <h1>Calendrier des Rencontres</h1>

    <?php if (empty($events)): ?>
        <p>Aucun événement programmé pour le moment. Revenez bientôt !</p>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($events as $evt):
                $id_evt   = (int)$evt['id_evenement'];
                $titre    = h($evt['titre']);
                $type     = h($evt['type_evt']);
                $desc     = h($evt['description']);
                $date_sql = $evt['date_heure_debut'];
                $date_fr  = date('d/m/Y H:i', strtotime($date_sql));
                $deja_inscrit = in_array($id_evt, $inscrits);
            ?>
                <article>
                    <header>
                        <strong><?php echo $titre; ?></strong>
                        <span class="badge"><?php echo $type; ?></span>
                    </header>
                    <p><?php echo $desc; ?></p>
                    <footer>
                        <small>📅 <?php echo $date_fr; ?></small>
                        <br>
                        <?php if ($deja_inscrit): ?>
                            <button class="secondary" disabled>Inscrit ✓</button>
                        <?php else: ?>
                            <button class="btn-inscription" data-id="<?php echo $id_evt; ?>">S'inscrire</button>
                        <?php endif; ?>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Sélectionne tous les boutons d'inscription
    const buttons = document.querySelectorAll('.btn-inscription');

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();

            const idEvenement = this.getAttribute('data-id');
            const originalText = this.textContent;

            // Désactiver le bouton pendant la requête
            this.disabled = true;
            this.textContent = 'Inscription...';

            // Envoi de la requête AJAX
            fetch('../actions/inscription_evt.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id_evenement=' + encodeURIComponent(idEvenement)
            })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Erreur réseau');
                }
                return response.json();
            })
            .then(function (data) {
                if (data.success) {
                    // Mise à jour immédiate du bouton
                    btn.textContent = 'Inscrit ✓';
                    btn.classList.add('secondary');
                    btn.disabled = true;

                    // Simulation SMS : notification toast
                    afficherToast('📱 [SMS OLD-DATING] : Félicitations, votre inscription à l\'événement a bien été confirmée !');
                } else {
                    // Réafficher le bouton normal si échec
                    btn.textContent = originalText;
                    btn.disabled = false;
                    alert(data.message || 'Erreur lors de l\'inscription.');
                }
            })
            .catch(function (err) {
                console.error(err);
                btn.textContent = originalText;
                btn.disabled = false;
                alert('Erreur de connexion. Veuillez réessayer.');
            });
        });
    });

    /**
     * Affiche une notification toast temporaire en haut de l'écran.
     * Utilise le style Pico CSS pour rester cohérent.
     */
    function afficherToast(message) {
        // Créer l'élément toast
        const toast = document.createElement('div');
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: #2a9d8f;
            color: #fff;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            z-index: 9999;
            font-size: 1.1rem;
            max-width: 90%;
            text-align: center;
            transition: opacity 0.3s ease;
        `;
        toast.textContent = message;

        document.body.appendChild(toast);

        // Disparaître après 5 secondes
        setTimeout(function () {
            toast.style.opacity = '0';
            setTimeout(function () {
                toast.remove();
            }, 300);
        }, 5000);
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
