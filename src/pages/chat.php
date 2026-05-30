<?php
/**
 * Page de chat senior (Split‑Screen)
 * Colonne gauche : liste des contacts (Salon Général + autres seniors)
 * Colonne droite : boîte de dialogue et formulaire d'envoi
 * AJAX Polling toutes les 2 secondes.
 */

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../auth/login.php');

$current_user_id = (int)$_SESSION['id_user'];

// Récupération de la liste des autres seniors (id, pseudo, avatar)
$stmt_users = $pdo->prepare('SELECT id_user, pseudo, avatar FROM utilisateur WHERE id_user != :current_user ORDER BY pseudo ASC');
$stmt_users->execute([':current_user' => $current_user_id]);
$other_users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);
?>

<section>
    <h1>Chat Senior</h1>

    <div class="grid" style="grid-template-columns: 30% 70%; gap: 1rem;">
        <!-- Colonne gauche : liste des contacts -->
        <article>
            <h2>Contacts</h2>
            <ul style="list-style: none; padding: 0;">
                <!-- Salon Général (toujours en premier) -->
                <li>
                    <button class="contact-btn active" data-id="0" style="width:100%; text-align:left; margin-bottom:0.25rem;">
                        💬 Salon Général
                    </button>
                </li>
                <?php foreach ($other_users as $u): ?>
                <li>
                    <button class="contact-btn" data-id="<?php echo (int)$u['id_user']; ?>" style="width:100%; text-align:left; margin-bottom:0.25rem;">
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
                        <input type="hidden" id="id_destinataire" name="id_destinataire" value="0">
                        <button type="submit">Envoyer</button>
                    </div>
                </div>
            </form>
        </article>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const messagesContainer = document.getElementById('messages-container');
    const chatBox           = document.getElementById('chat-box');
    const chatForm          = document.getElementById('chat-form');
    const messageInput      = document.getElementById('message-input');
    const typeSelect        = document.getElementById('type-message-select');
    const hiddenDest        = document.getElementById('id_destinataire');
    const chatTitle         = document.getElementById('chat-title');
    const contactButtons    = document.querySelectorAll('.contact-btn');

    // Identifiant de l'utilisateur connecté (injecté par PHP)
    const currentUserId = <?php echo $current_user_id; ?>;

    // Contact actif (0 = Salon Général)
    let activeContactId = 0;

    // ID du dernier message connu (pour le polling incrémental)
    let lastMessageId = 0;

    // ---------- Gestion des contacts ----------
    contactButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            // Retirer la classe active de tous les boutons
            contactButtons.forEach(function (b) { b.classList.remove('active'); });
            this.classList.add('active');

            const contactId = parseInt(this.getAttribute('data-id'));
            activeContactId = contactId;

            // Mettre à jour le titre
            if (contactId === 0) {
                chatTitle.textContent = 'Discussion : Salon Général';
            } else {
                // Récupérer le pseudo depuis le texte du bouton (après l'image)
                const pseudo = this.textContent.trim();
                chatTitle.textContent = 'Discussion avec ' + pseudo;
            }

            // Mettre à jour le champ caché
            hiddenDest.value = contactId;

            // Réinitialiser le compteur et vider le conteneur
            lastMessageId = 0;
            messagesContainer.innerHTML = '';

            // Recharger immédiatement les messages
            chargerMessages();
        });
    });

    // ---------- Chargement des messages (AJAX Polling incrémental) ----------
    function chargerMessages() {
        const url = '../actions/get_messages.php?dest_id=' + activeContactId + '&last_id=' + lastMessageId;

        fetch(url)
            .then(function (response) {
                if (!response.ok) throw new Error('Erreur réseau');
                return response.json();
            })
            .then(function (messages) {
                // Si c'est un premier chargement (lastMessageId === 0), on vide le conteneur
                if (lastMessageId === 0) {
                    messagesContainer.innerHTML = '';
                }

                if (messages.length === 0) {
                    // Si le conteneur est vide, afficher un message d'attente
                    if (messagesContainer.innerHTML === '') {
                        messagesContainer.innerHTML = '<p style="text-align:center;">Aucun message pour le moment.</p>';
                    }
                    return;
                }

                // Supprimer le message "Aucun message" s'il existe
                const emptyMsg = messagesContainer.querySelector('p');
                if (emptyMsg && messagesContainer.children.length === 1) {
                    emptyMsg.remove();
                }

                // Ajouter chaque nouveau message à la suite
                messages.forEach(function (msg) {
                    const html = buildMessageHtml(msg);
                    messagesContainer.insertAdjacentHTML('beforeend', html);
                });

                // Mettre à jour l'ID du dernier message connu
                const lastMsg = messages[messages.length - 1];
                lastMessageId = parseInt(lastMsg.id_message);

                // Défiler vers le bas uniquement si de nouveaux messages ont été ajoutés
                chatBox.scrollTop = chatBox.scrollHeight;
            })
            .catch(function (err) {
                console.error('Erreur chargement messages:', err);
            });
    }

    // ---------- Construction HTML d'un message ----------
    function buildMessageHtml(msg) {
        // Style festif selon le type de message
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

        const pseudo = escapeHtml(msg.pseudo);
        const avatar = msg.avatar ? escapeHtml(msg.avatar) : 'default_avatar.png';
        const avatarUrl = '../assets/img/' + avatar;

        const dateObj = new Date(msg.date_envoi);
        const dateStr = dateObj.toLocaleString('fr-FR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        const contenu = escapeHtml(msg.contenu);

        let displayPseudo = pseudo;
        if (parseInt(msg.id_expediteur) === currentUserId) {
            displayPseudo = 'Vous';
        }

        return `
            <div class="message" style="${extraStyle}">
                <div style="display:flex;align-items:center;gap:0.5rem;">
                    <img src="${avatarUrl}" alt="Avatar" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                    <strong>${displayPseudo}</strong>
                    <small>${dateStr}</small>
                </div>
                <div style="margin-top:0.25rem;">
                    ${prefixEmoji}${contenu}
                </div>
            </div>
        `;
    }

    // ---------- Utilitaire d'échappement HTML ----------
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    // ---------- Polling toutes les 2 secondes ----------
    setInterval(chargerMessages, 2000);

    // Premier chargement (Salon Général)
    chargerMessages();

    // ---------- Envoi du formulaire (AJAX) ----------
    chatForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const contenu = messageInput.value.trim();
        if (contenu === '') return;

        const typeMessage = typeSelect.value;
        const idDest = hiddenDest.value; // déjà mis à jour par le clic

        const formData = new FormData();
        formData.append('contenu', contenu);
        formData.append('type_message', typeMessage);
        formData.append('id_destinataire', idDest);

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
                messageInput.value = '';
                chargerMessages(); // rechargement immédiat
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
