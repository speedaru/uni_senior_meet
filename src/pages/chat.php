<?php
/**
 * Page de chat senior (Split‑Screen)
 * Colonne gauche : liste des contacts (Salon Général + autres seniors)
 * Colonne droite : boîte de dialogue et formulaire d'envoi
 * AJAX Polling toutes les 2 secondes.
 * Le JavaScript est externalisé dans assets/js/chat.js.
 * Le contact actif est conservé dans l'URL (paramètre GET contact).
 */

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../auth/login.php');

$current_user_id = (int)$_SESSION['id_user'];

// Récupération de la liste des autres seniors (id, pseudo, avatar)
$stmt_users = $pdo->prepare('SELECT id_user, pseudo, avatar FROM utilisateur WHERE id_user != :current_user ORDER BY pseudo ASC');
$stmt_users->execute([':current_user' => $current_user_id]);
$other_users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

// Contact initial depuis l'URL (par défaut 0 = Salon Général)
$initial_contact = isset($_GET['contact']) ? (int)$_GET['contact'] : 0;
?>

<section>
    <h1>Chat Senior</h1>

    <!-- Élément caché pour passer l'ID utilisateur et le contact initial au JavaScript -->
    <div id="chat-app-data" data-userid="<?php echo $current_user_id; ?>" data-contactid="<?php echo $initial_contact; ?>" style="display:none;"></div>

    <div class="grid" style="grid-template-columns: 30% 70%; gap: 1rem;">
        <!-- Colonne gauche : liste des contacts -->
        <article>
            <h2>Contacts</h2>
            <ul style="list-style: none; padding: 0;">
                <!-- Salon Général (toujours en premier) -->
                <li>
                    <button class="contact-btn <?php echo ($initial_contact === 0) ? 'active' : ''; ?>" data-id="0" style="width:100%; text-align:left; margin-bottom:0.25rem;">
                        💬 Salon Général
                    </button>
                </li>
                <?php foreach ($other_users as $u): ?>
                <li>
                    <button class="contact-btn <?php echo ((int)$u['id_user'] === $initial_contact) ? 'active' : ''; ?>" data-id="<?php echo (int)$u['id_user']; ?>" style="width:100%; text-align:left; margin-bottom:0.25rem;">
                        <img src="../assets/img/<?php echo h($u['avatar'] ?? 'default_avatar.png'); ?>" alt="Avatar" style="width:24px;height:24px;border-radius:50%;vertical-align:middle;margin-right:0.5rem;">
                        <?php echo h($u['pseudo']); ?>
                    </button>
                </li>
                <?php endforeach; ?>
            </ul>
        </article>

        <!-- Colonne droite : zone de chat -->
        <article>
            <h2 id="chat-title">Discussion : Salon Général</h2>

            <!-- Boîte à messages -->
            <div id="chat-box" style="height: 350px; overflow-y: auto; padding: 0.5rem; margin-bottom: 1rem;">
                <div id="messages-container">
                    <!-- Les messages seront injectés ici par JavaScript -->
                </div>
            </div>

            <!-- Formulaire d'envoi -->
            <form id="chat-form" method="post" action="../actions/send_message.php">
                <div class="grid" style="grid-template-columns: 1fr auto auto;">
                    <div>
                        <input type="text" id="message-input" name="contenu" placeholder="Écrivez votre message..." required>
                    </div>
                    <div>
                        <select id="type-message-select" name="type_message">
                            <option value="standard">💬 Standard</option>
                            <option value="anniversaire">🎂 Anniversaire</option>
                            <option value="fetes">🎉 Fêtes</option>
                        </select>
                    </div>
                    <div>
                        <input type="hidden" id="id_destinataire" name="id_destinataire" value="<?php echo $initial_contact; ?>">
                        <button type="submit">Envoyer</button>
                    </div>
                </div>
            </form>
        </article>
    </div>
</section>

<script src="../assets/js/chat.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
