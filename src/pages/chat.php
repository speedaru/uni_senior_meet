<?php
/**
 * Page de chat senior (salon de discussion commun)
 * Utilise AJAX Polling pour rafraîchir les messages toutes les 2 secondes.
 * Permet d'envoyer des messages à un correspondant spécifique.
 */

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../auth/login.php');

$current_user_id = (int)$_SESSION['id_user'];

// Récupération de la liste des autres seniors
$stmt_users = $pdo->prepare('SELECT id_user, pseudo FROM utilisateur WHERE id_user != :current_user ORDER BY pseudo ASC');
$stmt_users->execute([':current_user' => $current_user_id]);
$other_users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

// Construction d'un tableau associatif id => pseudo pour le JavaScript
$users_map = [];
foreach ($other_users as $u) {
    $users_map[(int)$u['id_user']] = $u['pseudo'];
}
$users_json = json_encode($users_map);
?>

<section>
    <h1>Chat Senior</h1>

    <!-- Boîte de dialogue -->
    <article id="chat-box" style="height: 400px; overflow-y: auto; padding: 1rem;">
        <div id="messages-container">
            <!-- Les messages seront injectés ici par JavaScript -->
        </div>
    </article>

    <!-- Formulaire d'envoi -->
    <form id="chat-form" method="post" action="../actions/send_message.php" style="margin-top: 1rem;">
        <div class="grid">
            <div>
                <input type="text" id="message-input" name="contenu" placeholder="Écrivez votre message..." required>
            </div>
            <div>
                <select id="type-message-select" name="type_message">
                    <option value="standard">💬 Standard</option>
                    <option value="anniversaire">🎂 Joyeux Anniversaire</option>
                    <option value="fetes">🎉 Bonnes Fêtes</option>
                </select>
            </div>
            <div>
                <select id="id_destinataire" name="id_destinataire" required>
                    <option value="">-- Envoyer à (Choisir un correspondant) --</option>
                    <?php foreach ($other_users as $u): ?>
                        <option value="<?php echo (int)$u['id_user']; ?>"><?php echo h($u['pseudo']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit">Envoyer</button>
            </div>
        </div>
    </form>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const messagesContainer = document.getElementById('messages-container');
    const chatForm = document.getElementById('chat-form');
    const messageInput = document.getElementById('message-input');
    const typeSelect = document.getElementById('type-message-select');
    const destinataireSelect = document.getElementById('id_destinataire');

    // Identifiant de l'utilisateur connecté (injecté par PHP)
    const currentUserId = <?php echo $current_user_id; ?>;
    // Tableau associatif id => pseudo pour tous les autres utilisateurs
    const users = <?php echo $users_json; ?>;

    // Fonction pour charger les messages via AJAX
    function chargerMessages() {
        fetch('../actions/get_messages.php')
            .then(function (response) {
                if (!response.ok) throw new Error('Erreur réseau');
                return response.json();
            })
            .then(function (messages) {
                // Vider le conteneur
                messagesContainer.innerHTML = '';

                if (messages.length === 0) {
                    messagesContainer.innerHTML = '<p style="text-align:center;">Aucun message pour le moment. Soyez le premier à écrire !</p>';
                    return;
                }

                // Parcourir les messages et créer les éléments HTML
                messages.forEach(function (msg) {
                    const messageDiv = document.createElement('div');
                    messageDiv.className = 'message';

                    // Appliquer un style festif selon le type de message
                    let extraStyle = '';
                    let prefixEmoji = '';
                    if (msg.type_message === 'anniversaire') {
                        extraStyle = 'background: rgba(255, 193, 7, 0.2); padding: 0.5rem; margin-bottom: 0.5rem; border-radius: 4px;';
                        prefixEmoji = '🎂 ';
                    } else if (msg.type_message === 'fetes') {
                        extraStyle = 'background: rgba(40, 167, 69, 0.2); padding: 0.5rem; margin-bottom: 0.5rem; border-radius: 4px;';
                        prefixEmoji = '🎉 ';
                    } else {
                        extraStyle = 'padding: 0.5rem; margin-bottom: 0.5rem;';
                    }

                    messageDiv.style.cssText = extraStyle;

                    // Déterminer le pseudo à afficher
                    let displayPseudo = '';
                    let avatar = msg.avatar ? escapeHtml(msg.avatar) : 'default_avatar.png';
                    let avatarUrl = '../assets/img/' + avatar;

                    if (parseInt(msg.id_expediteur) === currentUserId) {
                        // Message envoyé par l'utilisateur connecté
                        const destPseudo = msg.destinataire_pseudo ? escapeHtml(msg.destinataire_pseudo) : 'Inconnu';
                        displayPseudo = 'Vous (à ' + destPseudo + ')';
                    } else {
                        // Message reçu
                        displayPseudo = escapeHtml(msg.pseudo);
                    }

                    // Date formatée
                    const dateObj = new Date(msg.date_envoi);
                    const dateStr = dateObj.toLocaleString('fr-FR', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });

                    // Contenu du message
                    const contenu = escapeHtml(msg.contenu);

                    messageDiv.innerHTML = `
                        <div style="display:flex;align-items:center;gap:0.5rem;">
                            <img src="${avatarUrl}" alt="Avatar" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                            <strong>${displayPseudo}</strong>
                            <small>${dateStr}</small>
                        </div>
                        <div style="margin-top:0.25rem;">
                            ${prefixEmoji}${contenu}
                        </div>
                    `;

                    messagesContainer.appendChild(messageDiv);
                });

                // Faire défiler vers le bas pour voir les nouveaux messages
                const chatBox = document.getElementById('chat-box');
                chatBox.scrollTop = chatBox.scrollHeight;
            })
            .catch(function (err) {
                console.error('Erreur chargement messages:', err);
            });
    }

    // Fonction utilitaire pour échapper le HTML
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    // Intervalles de polling toutes les 2 secondes
    setInterval(chargerMessages, 2000);

    // Premier chargement immédiat
    chargerMessages();

    // Gestion de la soumission du formulaire
    chatForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const contenu = messageInput.value.trim();
        if (contenu === '') return;

        const typeMessage = typeSelect.value;
        const idDestinataire = destinataireSelect.value;

        if (!idDestinataire) {
            alert('Veuillez choisir un destinataire.');
            return;
        }

        const formData = new FormData();
        formData.append('contenu', contenu);
        formData.append('type_message', typeMessage);
        formData.append('id_destinataire', idDestinataire);

        fetch('../actions/send_message.php', {
            method: 'POST',
            body: formData
        })
        .then(function (response) {
            if (!response.ok) throw new Error('Erreur réseau');
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                // Réinitialiser le champ texte
                messageInput.value = '';
                // Recharger immédiatement les messages pour voir le nouveau
                chargerMessages();
            } else {
                alert(data.message || 'Erreur lors de l\'envoi.');
            }
        })
        .catch(function (err) {
            console.error('Erreur envoi message:', err);
            alert('Erreur de connexion.');
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
