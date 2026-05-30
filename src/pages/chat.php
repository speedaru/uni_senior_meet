<?php
/**
 * Page de chat senior (salon de discussion commun)
 * Utilise AJAX Polling pour rafraîchir les messages toutes les 2 secondes.
 */

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth_functions.php';

require_login('../auth/login.php');
?>

<section>
    <h1>Chat Senior</h1>

    <!-- Boîte de dialogue -->
    <article id="chat-box" style="height: 400px; overflow-y: auto; padding: 1rem; background: #f9f9f9; border: 1px solid #ddd; border-radius: 8px;">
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
                    messagesContainer.innerHTML = '<p style="text-align:center;color:#888;">Aucun message pour le moment. Soyez le premier à écrire !</p>';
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
                        extraStyle = 'background: #fff3cd; border-left: 4px solid #ffc107; padding: 0.5rem; margin-bottom: 0.5rem; border-radius: 4px;';
                        prefixEmoji = '🎂 ';
                    } else if (msg.type_message === 'fetes') {
                        extraStyle = 'background: #d4edda; border-left: 4px solid #28a745; padding: 0.5rem; margin-bottom: 0.5rem; border-radius: 4px;';
                        prefixEmoji = '🎉 ';
                    } else {
                        extraStyle = 'padding: 0.5rem; margin-bottom: 0.5rem; border-bottom: 1px solid #eee;';
                    }

                    messageDiv.style.cssText = extraStyle;

                    // Pseudo et avatar
                    const pseudo = escapeHtml(msg.pseudo);
                    const avatar = msg.avatar ? escapeHtml(msg.avatar) : 'default_avatar.png';
                    const avatarUrl = '../assets/img/' + avatar;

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
                            <strong>${pseudo}</strong>
                            <small style="color:#888;">${dateStr}</small>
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

        const formData = new FormData();
        formData.append('contenu', contenu);
        formData.append('type_message', typeMessage);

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
