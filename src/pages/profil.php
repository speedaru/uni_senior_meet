<?php
/**
 * Page de profil utilisateur (Senior)
 * Permet de consulter ses informations personnelles, de modifier son statut de chat
 * et de télécharger une photo de profil de manière sécurisée.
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

// --- Traitement du formulaire d'upload de photo de profil (ultra-sécurisé) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo_profil']) && $_FILES['photo_profil']['error'] === UPLOAD_ERR_OK) {
    $tmp_path = $_FILES['photo_profil']['tmp_name'];

    // Vérification du vrai type MIME via finfo (plus fiable que mime_content_type)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $tmp_path);
    finfo_close($finfo);

    // Tableau des types MIME autorisés avec leur extension correspondante
    $allowed_mimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($allowed_mimes[$mime_type])) {
        $error_message = "Type de fichier non autorisé. Seuls les formats JPEG, PNG, WebP et GIF sont acceptés.";
    } else {
        $extension = $allowed_mimes[$mime_type];

        // Génération d'un nom de fichier sécurisé : avatar_{id_user}_{timestamp}.ext
        $new_filename = 'avatar_' . (int)$_SESSION['id_user'] . '_' . time() . '.' . $extension;
        $destination = __DIR__ . '/../assets/img/' . $new_filename;

        // Déplacement du fichier temporaire vers le dossier assets/img
        if (move_uploaded_file($tmp_path, $destination)) {
            // Mise à jour de la base de données
            try {
                $stmt = $pdo->prepare("UPDATE utilisateur SET avatar = ? WHERE id_user = ?");
                $stmt->execute([$new_filename, $_SESSION['id_user']]);
                $success_message = "Votre photo de profil a bien été mise à jour.";
            } catch (PDOException $e) {
                // En cas d'erreur SQL, on supprime le fichier uploadé pour ne pas laisser d'orphelin
                unlink($destination);
                $error_message = "Erreur technique lors de la mise à jour de la base de données.";
            }
        } else {
            $error_message = "Erreur lors du déplacement du fichier.";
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

// Chemin de l'avatar (par défaut si non défini)
$avatar_file = $user['avatar'] ?? 'default_avatar.png';
$avatar_path = '../assets/img/' . $avatar_file;
?>

<main class="container" style="padding-top:0.5rem;">
    <h1 style="margin-top:0.25rem; margin-bottom:0.5rem; font-size:1.5rem;">Mon Profil</h1>

    <?php if ($success_message): ?>
        <article class="alert alert-success" role="alert" style="padding:0.5rem; margin-bottom:0.5rem;">
            <?php echo h($success_message); ?>
        </article>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <article class="alert alert-danger" role="alert" style="padding:0.5rem; margin-bottom:0.5rem;">
            <?php echo h($error_message); ?>
        </article>
    <?php endif; ?>

    <div class="grid">
        <!-- Carte d'identité avec avatar -->
        <article style="padding:1rem;">
            <header style="padding:0.25rem 0.5rem;">
                <h2 style="margin:0; font-size:1.2rem;">Mes informations</h2>
            </header>
            <div style="text-align: center;">
                <img src="<?php echo h($avatar_path); ?>"
                     alt="Avatar de <?php echo h($user['pseudo']); ?>"
                     style="max-width: 100px; border-radius: 50%; margin-bottom: 0.5rem;">
            </div>
            <table style="font-size:0.9rem;">
                <tr>
                    <th style="padding:0.15rem 0.5rem;">Nom</th>
                    <td style="padding:0.15rem 0.5rem;"><?php echo h($user['nom']); ?></td>
                </tr>
                <tr>
                    <th style="padding:0.15rem 0.5rem;">Prénom</th>
                    <td style="padding:0.15rem 0.5rem;"><?php echo h($user['prenom']); ?></td>
                </tr>
                <tr>
                    <th style="padding:0.15rem 0.5rem;">Pseudo</th>
                    <td style="padding:0.15rem 0.5rem;"><?php echo h($user['pseudo']); ?></td>
                </tr>
                <tr>
                    <th style="padding:0.15rem 0.5rem;">Email</th>
                    <td style="padding:0.15rem 0.5rem;"><?php echo h($user['email']); ?></td>
                </tr>
                <tr>
                    <th style="padding:0.15rem 0.5rem;">Téléphone</th>
                    <td style="padding:0.15rem 0.5rem;"><?php echo h($user['num_tel']); ?></td>
                </tr>
                <tr>
                    <th style="padding:0.15rem 0.5rem;">Statut actuel</th>
                    <td style="padding:0.15rem 0.5rem;"><?php echo h($user['statut_chat']); ?></td>
                </tr>
            </table>

            <!-- Formulaire d'upload de photo de profil -->
            <hr style="margin:0.5rem 0;">
            <h3 style="margin:0 0 0.25rem 0; font-size:1rem;">Changer ma photo de profil</h3>
            <form action="profil.php" method="POST" enctype="multipart/form-data" style="margin:0;">
                <label for="photo_profil" style="font-size:0.9rem; margin-bottom:0.25rem;">Sélectionnez une image (JPEG, PNG, WebP ou GIF) :</label>
                <input type="file" name="photo_profil" id="photo_profil" accept="image/jpeg,image/png,image/webp,image/gif" required style="font-size:0.9rem;">
                <button type="submit" class="primary" style="margin-top:0.25rem; padding:0.25rem 0.75rem; font-size:0.9rem;">Télécharger</button>
            </form>
        </article>

        <!-- Formulaire de modification du statut -->
        <article style="padding:1rem;">
            <header style="padding:0.25rem 0.5rem;">
                <h2 style="margin:0; font-size:1.2rem;">Modifier mon statut</h2>
            </header>
            <form action="profil.php" method="POST" style="margin:0;">
                <label for="statut_chat" style="font-size:0.9rem; margin-bottom:0.25rem;">Choisissez votre statut :</label>
                <select name="statut_chat" id="statut_chat" required style="font-size:0.9rem;">
                    <option value="">-- Sélectionnez --</option>
                    <option value="en ligne" <?php echo ($user['statut_chat'] === 'en ligne') ? 'selected' : ''; ?>>En ligne</option>
                    <option value="absent" <?php echo ($user['statut_chat'] === 'absent') ? 'selected' : ''; ?>>Absent</option>
                    <option value="ne pas déranger" <?php echo ($user['statut_chat'] === 'ne pas déranger') ? 'selected' : ''; ?>>Ne pas déranger</option>
                    <option value="hors ligne" <?php echo ($user['statut_chat'] === 'hors ligne') ? 'selected' : ''; ?>>Hors ligne</option>
                </select>
                <button type="submit" class="primary" style="margin-top:0.25rem; padding:0.25rem 0.75rem; font-size:0.9rem;">Mettre à jour</button>
            </form>
        </article>
    </div>
</main>

<?php require_once '../includes/footer.php'; ?>
