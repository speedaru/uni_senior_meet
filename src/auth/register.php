<?php
require_once '../includes/header.php';

$err = null;
$suc = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom    = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $tel    = trim($_POST['tel'] ?? '');
    $pseudo = trim($_POST['pseudo'] ?? '');
    $mdp    = $_POST['mdp'] ?? '';

    if (empty($nom) || empty($prenom) || empty($email) || empty($tel) || empty($pseudo) || empty($mdp)) {
        $err = "Tous les champs sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = "L'adresse email n'est pas valide.";
    } elseif (strlen($mdp) < 6) {
        $err = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        try {
            $hash = password_hash($mdp, PASSWORD_DEFAULT);

            $sql = "INSERT INTO utilisateur (nom, prenom, email, num_tel, pseudo, mdp_hash, role_user)
                    VALUES (?, ?, ?, ?, ?, ?, 'senior')";
            $q = $pdo->prepare($sql);
            $q->execute([$nom, $prenom, $email, $tel, $pseudo, $hash]);

            $suc = "Compte créé avec succès ! Vous pouvez vous connecter.";

            // Simulation d'un SMS de confirmation (toast JS)
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    const toast = document.createElement('div');
                    toast.style.position = 'fixed';
                    toast.style.bottom = '20px';
                    toast.style.right = '20px';
                    toast.style.backgroundColor = '#28a745';
                    toast.style.color = '#fff';
                    toast.style.padding = '15px 25px';
                    toast.style.borderRadius = '8px';
                    toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.2)';
                    toast.style.zIndex = '9999';
                    toast.style.fontSize = '1rem';
                    toast.innerText = '📱 SMS de confirmation envoyé au ' + '" . htmlspecialchars($tel, ENT_QUOTES) . "';
                    document.body.appendChild(toast);
                    setTimeout(() => { toast.remove(); }, 5000);
                });
            </script>";

        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                $err = "Ce pseudo ou cet email est déjà utilisé.";
            } else {
                $err = "Erreur technique lors de l'inscription. Code : " . $e->getCode();
            }
        }
    }
}
?>

<main class="container">
    <article>
        <header>
            <h2>Rejoindre Old Dating</h2>
            <p>Créez votre compte pour rencontrer d'autres seniors</p>
        </header>

        <?php if ($err): ?>
            <div class="alert alert-danger" role="alert">
                <b>Attention :</b> <?php echo htmlspecialchars($err); ?>
            </div>
        <?php endif; ?>

        <?php if ($suc): ?>
            <div class="alert alert-success" role="alert">
                <b>Félicitations :</b> <?php echo htmlspecialchars($suc); ?>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <div class="grid">
                <label for="nom">
                    Nom
                    <input type="text" name="nom" id="nom" value="<?php echo isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : ''; ?>" required>
                </label>

                <label for="prenom">
                    Prénom
                    <input type="text" name="prenom" id="prenom" value="<?php echo isset($_POST['prenom']) ? htmlspecialchars($_POST['prenom']) : ''; ?>" required>
                </label>
            </div>

            <label for="email">
                Adresse email
                <input type="email" name="email" id="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
            </label>

            <label for="tel">
                Numéro de téléphone
                <input type="tel" name="tel" id="tel" value="<?php echo isset($_POST['tel']) ? htmlspecialchars($_POST['tel']) : ''; ?>" required>
            </label>

            <label for="pseudo">
                Pseudo (nom d'utilisateur)
                <input type="text" name="pseudo" id="pseudo" value="<?php echo isset($_POST['pseudo']) ? htmlspecialchars($_POST['pseudo']) : ''; ?>" required>
            </label>

            <label for="mdp">
                Mot de passe (min. 6 caractères)
                <input type="password" name="mdp" id="mdp" required>
            </label>

            <button type="submit" class="contrast">S'inscrire</button>
        </form>

        <footer>
            <p>Déjà un compte ? <a href="login.php"><strong>Connectez-vous</strong></a></p>
            <p><a href="../index.php">Retour à l'accueil</a></p>
        </footer>
    </article>
</main>

<?php require_once '../includes/footer.php'; ?>
