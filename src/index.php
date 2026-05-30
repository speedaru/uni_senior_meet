<?php
require_once 'includes/header.php';
?>

<section>
    <?php if (!isset($_SESSION['id_user'])): ?>
        <article>
            <h1>Bienvenue sur Old Dating</h1>
            <p>Un espace de rencontres amicales pour seniors. Inscrivez-vous ou connectez-vous pour rompre l'isolement et partager des moments conviviaux.</p>
            <p>
                <a href="<?php echo $base_url; ?>auth/register.php" role="button">Créer un compte</a>
                <a href="<?php echo $base_url; ?>auth/login.php" role="button" class="secondary">Se connecter</a>
            </p>
        </article>
    <?php else: ?>
        <h1>Bonjour <?php echo h($_SESSION['username']); ?> !</h1>
        <div class="grid">
            <article>
                <h2>Événements</h2>
                <p>Consultez le calendrier des rencontres et inscrivez-vous.</p>
                <a href="<?php echo $base_url; ?>pages/evenements.php" role="button">Voir les événements</a>
            </article>
            <article>
                <h2>Mon Agenda</h2>
                <p>Gérez vos rendez-vous et anniversaires.</p>
                <a href="<?php echo $base_url; ?>pages/agenda.php" role="button">Accéder à mon agenda</a>
            </article>
            <article>
                <h2>Chat Senior</h2>
                <p>Discutez avec les autres membres.</p>
                <a href="<?php echo $base_url; ?>pages/chat.php" role="button">Ouvrir le chat</a>
            </article>
        </div>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>
