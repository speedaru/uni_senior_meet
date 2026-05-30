<?php
/**
 * Page de profil utilisateur (Senior)
 * Permet de consulter ses informations personnelles et de modifier son statut de chat.
 * Sécurisée par require_login.
 */

require_once '../includes/header.php';
require_login("../auth/login.php");

$success_message = '';
$error_message   = '';

// --- Traitement du formulaire de modification du statut ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['statut_chat'])) {
    $new_statut = trim($_POST['statut_chat']);

    // Validation : le statut doit correspondre à une des valeurs ENUM autorisées
    $allowed_statuses = ['en ligne', 'absent', 'ne pas déranger', 'hors ligne'];
    if (!in_array($new_statut, $allowed_statuses, true)) {
        $error_message = "Statut invalide.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE utilisateur SET statut_chat = ? WHERE id_user = ?");
            $stmt->execute([$new_statut, $_SESSION['id_user']]);

            // Mise à jour de la session pour un affichage immédiat
            $_SESSION['statut_chat'] = $new_statut;

            $success_message = "Votre statut a bien été mis à jour.";
        } catch (PDOException $e) {
            $error_message = "Une erreur technique est survenue lors de la mise à jour.";
        }
    }
}

// --- Récupération des informations de l'utilisateur connecté ---
$user = null;
try {
    $stmt = $pdo->prepare("SELECT id_user, nom, prenom, email, num_tel, pseudo, avatar, statut_chat FROM utilisateur WHERE id_user = ?");
    $stmt->execute([$_SESSION['id_user']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Impossible de récupérer vos informations.";
}

// Si l'utilisateur n'existe pas (cas improbable), on redirige
if (!$user) {
    header("Location: ../auth/logout.php");
    exit;
}

// URL de l'avatar par défaut (Discord)
$default_avatar_url = 'https://media.discordapp.net/attachments/1028708160682332260/1510317324329287832/default_pfp.png?ex=6a1c601e&is=6a1b0e9e&hm=d4e9acac754b3254a3d7c0589163cca961767e825404dca5c0a231c277e3a84b&=&format=webp&quality=lossless';

// Chemin de l'avatar (par défaut si non défini)
$avatar_file = $user['avatar'] ?? 'default_avatar.png';
$avatar_path = (!empty($avatar_file) && $avatar_file !== 'default_avatar.png') ? '../assets/img/' . $avatar_file : $default_avatar_url;
?>

<main class="container">
    <h1>Mon Profil</h1>

    <?php if ($success_message): ?>
        <article class="alert alert-success" role="alert">
            <?php echo h($success_message); ?>
        </article>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <article class="alert alert-danger" role="alert">
            <?php echo h($error_message); ?>
        </article>
    <?php endif; ?>

    <div class="grid">
        <!-- Carte d'identité avec avatar -->
        <article>
            <header>
                <h2>Mes informations</h2>
            </header>
            <div style="text-align: center;">
                <img src="<?php echo h($avatar_path); ?>"
                     alt="Avatar de <?php echo h($user['pseudo']); ?>"
                     style="max-width: 150px; border-radius: 50%; margin-bottom: 1rem;">
            </div>
            <table>
                <tr>
                    <th>Nom</th>
                    <td><?php echo h($user['nom']); ?></td>
                </tr>
                <tr>
                    <th>Prénom</th>
                    <td><?php echo h($user['prenom']); ?></td>
                </tr>
                <tr>
                    <th>Pseudo</th>
                    <td><?php echo h($user['pseudo']); ?></td>
                </tr>
                <tr>
                    <th>Email</th>
                    <td><?php echo h($user['email']); ?></td>
                </tr>
                <tr>
                    <th>Téléphone</th>
                    <td><?php echo h($user['num_tel']); ?></td>
                </tr>
                <tr>
                    <th>Statut actuel</th>
                    <td><?php echo h($user['statut_chat']); ?></td>
                </tr>
            </table>
        </article>

        <!-- Formulaire de modification du statut -->
        <article>
            <header>
                <h2>Modifier mon statut</h2>
            </header>
            <form action="profil.php" method="POST">
                <label for="statut_chat">Choisissez votre statut :</label>
                <select name="statut_chat" id="statut_chat" required>
                    <option value="">-- Sélectionnez --</option>
                    <option value="en ligne" <?php echo ($user['statut_chat'] === 'en ligne') ? 'selected' : ''; ?>>En ligne</option>
                    <option value="absent" <?php echo ($user['statut_chat'] === 'absent') ? 'selected' : ''; ?>>Absent</option>
                    <option value="ne pas déranger" <?php echo ($user['statut_chat'] === 'ne pas déranger') ? 'selected' : ''; ?>>Ne pas déranger</option>
                    <option value="hors ligne" <?php echo ($user['statut_chat'] === 'hors ligne') ? 'selected' : ''; ?>>Hors ligne</option>
                </select>
                <button type="submit" class="primary">Mettre à jour</button>
            </form>
        </article>
    </div>
</main>

<?php require_once '../includes/footer.php'; ?>
