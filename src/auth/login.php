<?php
/**
 * page de connexion
 * gere la connexion a un compte utilisateur
 */

require_once '../includes/header.php';

$url = $_POST['redirect'] ?? $_GET['redirect'] ?? '../index.php';
$url = sanitize_redirect_url($url);

$err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $p     = $_POST['password'] ?? '';

    if (empty($email) || empty($p)) {
        $err = "Veuillez remplir tous les champs.";
    } else {
        try {
            // On cherche l'utilisateur par son email (colonne email de la table utilisateur)
            $stmt = $pdo->prepare("SELECT id_user, email, pseudo, mdp_hash, role_user FROM utilisateur WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($p, $user['mdp_hash'])) {
                session_regenerate_id();

                $_SESSION['id_user'] = $user['id_user'];
                $_SESSION['email']   = $user['email'];
                $_SESSION['pseudo']  = $user['pseudo'];
                $_SESSION['username'] = $user['pseudo']; // alias for display
                $_SESSION['role']    = $user['role_user'];

                // Mise à jour de la date de dernière connexion
                $stmtUpdate = $pdo->prepare("UPDATE utilisateur SET date_derniere_connexion = CURRENT_TIMESTAMP WHERE id_user = ?");
                $stmtUpdate->execute([$user['id_user']]);

                header("Location: " . $url);
                exit();
            } else {
                $err = "Identifiants invalides.";
            }
        } catch (PDOException $e) {
            $err = "Une erreur technique est survenue.";
        }
    }
}
?>

<link rel="stylesheet" type="text/css" href="../css/login.css">

<main class="bloc-page">
    <div class="boite-login">
        <center>
            <h2>Connexion</h2>
            <p>Accédez à votre espace Old Dating</p>
        </center>

        <?php if ($err): ?>
            <div class="boite-erreur">
                <b>Attention :</b> <?php echo htmlspecialchars($err); ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($url); ?>">

            <p>
                <label for="email"><b>Adresse email :</b></label><br>
                <input type="email" name="email" id="email" placeholder="Votre email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
            </p>

            <p>
                <label for="password"><b>Mot de passe :</b></label><br>
                <input type="password" name="password" id="password" placeholder="Votre mot de passe" required>
            </p>

            <p>
                <input type="submit" value="Se connecter" class="btn-validation">
            </p>
        </form>

        <hr>

        <center>
            <p>Pas encore de compte ?</p>
            <a href="register.php"><b>Créer un compte</b></a>
        </center>
    </div>

    <br>
    <center>
        <a href="../index.php">Retour à l'accueil</a>
    </center>
</main>

<?php require_once '../includes/footer.php'; ?>
