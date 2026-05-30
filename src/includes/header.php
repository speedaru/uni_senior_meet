<?php
/**
 * header global
 * gere l'affichage dynamique des menus et l'ouverture de session - version academique epuree.
 */
require_once 'init.php';
?>

<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Old Dating - <?php echo ucfirst(str_replace('_', ' ', $current_page)); ?></title>

    <!-- Pico CSS CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@1/css/pico.min.css">
    <!-- Font Awesome CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body>

    <header class="container" style="padding-top:0.5rem; padding-bottom:0.5rem;">
        <nav style="padding:0.25rem 0;">
            <ul>
                <li><a href="<?php echo $base_url; ?>index.php" style="font-weight:bold;">Old Dating</a></li>
            </ul>
            <?php if (isset($_SESSION['id_user'])): ?>
            <ul>
                <li><a href="<?php echo $base_url; ?>index.php">Accueil</a></li>
                <li><a href="<?php echo $base_url; ?>pages/evenements.php">Calendrier</a></li>
                <li><a href="<?php echo $base_url; ?>pages/agenda.php">Agenda</a></li>
                <li><a href="<?php echo $base_url; ?>pages/chat.php">Chat</a></li>
            </ul>
            <?php endif; ?>
            <ul>
                <?php if (isset($_SESSION['id_user'])): ?>
                    <li><a href="<?php echo $base_url; ?>pages/profil.php"><?php echo h($_SESSION['username']); ?></a></li>
                    <li><a href="<?php echo $base_url; ?>auth/logout.php">Déconnexion</a></li>
                <?php else: ?>
                    <li><a href="<?php echo $base_url; ?>auth/login.php">Connexion</a></li>
                    <li><a href="<?php echo $base_url; ?>auth/register.php">Inscription</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main class="container">
