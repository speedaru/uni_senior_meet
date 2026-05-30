/**
 * Script de gestion du chat senior (Split‑Screen)
 * AJAX Polling incrémental avec verrouillage anti‑race‑condition
 * et détection des doublons par Set d'IDs.
 * Le contact actif est conservé dans l'URL (paramètre GET contact).
 * Suppression synchronisée en temps réel via le paramètre displayed.
 */

document.addEventListener('DOMContentLoaded', function () {
    // Récupération des éléments DOM
    const messagesContainer = document.getElementById('messages-container');
    const chatBox           = document.getElementById('chat-box');
    const chatForm          = document.getElementById('chat-form');
    const messageInput      = document.getElementById('message-input');
    const typeSelect        = document.getElementById('type-message-select');
    const hiddenDest        = document.getElementById('id_destinataire');
    const chatTitle         = document.getElementById('chat-title');
    const contactButtons    = document.querySelectorAll('.contact-btn');

    // Récupération des données depuis l'attribut data
    const chatAppData = document.getElementById('chat-app-data');
    const currentUserId = parseInt(chatAppData.getAttribute('data-userid'));
    const initialContactId = parseInt(chatAppData.getAttribute('data-contactid'));

    // Variables d'état
    let activeContactId = initialContactId; // 0 = Salon Général
    let lastMessageId = 0;            // ID du dernier message connu
    let isFetching = false;           // Verrou pour éviter les appels simultanés
    const displayedMessageIds = new Set(); // IDs déjà affichés

    // ---------- Mise à jour de l'URL (sans rechargement) ----------
    function updateUrl(contactId) {
        const url = new URL(window.location);
        url.searchParams.set('contact', contactId);
        window.history.replaceState({}, '', url);
    }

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

            // Mettre à jour l'URL
            updateUrl(contactId);

            // Réinitialiser complètement l'état pour le nouveau contact
            lastMessageId = 0;
            displayedMessageIds.clear();
            messagesContainer.innerHTML = '';

            // Recharger immédiatement les messages
            chargerMessages();

            // Forcer le défilement vers le bas pour une nouvelle conversation
            chatBox.scrollTop = chatBox.scrollHeight;
        });
    });

    // ---------- Initialisation du titre et du champ caché selon le contact initial ----------
    function initContact() {
        if (initialContactId === 0) {
            chatTitle.textContent = 'Discussion : Salon Général';
        } else {
            // Trouver le bouton correspondant pour récupérer le pseudo
            const btn = document.querySelector('.contact-btn[data-id="' + initialContactId + '"]');
            if (btn) {
                const pseudo = btn.textContent.trim();
                chatTitle.textContent = 'Discussion avec ' + pseudo;
            } else {
                chatTitle.textContent = 'Discussion : Salon Général';
            }
        }
        hiddenDest.value = initialContactId;
    }
    initContact();

    // ---------- Vérifier si l'utilisateur est en bas de la boîte de chat ----------
    function isScrolledToBottom() {
        const threshold = 50; // pixels de tolérance
        return (chatBox.scrollHeight - chatBox.scrollTop - chatBox.clientHeight) < threshold;
    }

    // ---------- Chargement des messages (AJAX Polling incrémental) ----------
    function chargerMessages() {
        // Verrouillage anti‑race‑condition
        if (isFetching) {
            return;
        }
        isFetching = true;

        // Ajouter le paramètre displayed avec les IDs déjà affichés
        const displayedParam = Array.from(displayedMessageIds).join(',');
        const url = '../actions/get_messages.php?dest_id=' + activeContactId + '&last_id=' + lastMessageId + '&displayed=' + encodeURIComponent(displayedParam);

        // Mémoriser si l'utilisateur était en bas avant la requête
        const wasAtBottom = isScrolledToBottom();

        fetch(url)
            .then(function (response) {
                if (!response.ok) throw new Error('Erreur réseau');
                return response.json();
            })
            .then(function (data) {
                // Traiter les messages supprimés (synchronisation temps réel)
                if (data.deleted && data.deleted.length > 0) {
                    data.deleted.forEach(function (deletedId) {
                        const msgDiv = document.querySelector('.message[data-msg-id="' + deletedId + '"]');
                        if (msgDiv) {
                            msgDiv.remove();
                            displayedMessageIds.delete(parseInt(deletedId));
                        }
                    });
                }

                const messages = data.messages || [];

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

                // Parcourir les messages reçus
                messages.forEach(function (msg) {
                    const msgId = parseInt(msg.id_message);

                    // Ignorer les messages déjà affichés (anti‑doublon absolu)
                    if (displayedMessageIds.has(msgId)) {
                        return;
                    }

                    // Ajouter le message au DOM
                    const html = buildMessageHtml(msg);
                    messagesContainer.insertAdjacentHTML('beforeend', html);

                    // Enregistrer l'ID dans le Set
                    displayedMessageIds.add(msgId);

                    // Mettre à jour lastMessageId avec le dernier ID traité
                    if (msgId > lastMessageId) {
                        lastMessageId = msgId;
                    }
                });

                // Défiler vers le bas uniquement si l'utilisateur était déjà en bas
                if (wasAtBottom) {
                    chatBox.scrollTop = chatBox.scrollHeight;
                }
            })
            .catch(function (err) {
                console.error('Erreur chargement messages:', err);
            })
            .finally(function () {
                isFetching = false; // Libérer le verrou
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
        const avatarFileName = msg.avatar ? escapeHtml(msg.avatar) : 'default_avatar.png';
        const avatarUrl = '../assets/img/' + avatarFileName;

        const dateObj = new Date(msg.date_envoi);
        const dateStr = dateObj.toLocaleString('fr-FR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        const contenu = escapeHtml(msg.contenu);

        const isOwnMessage = (parseInt(msg.id_expediteur) === currentUserId);
        let displayPseudo = pseudo;
        if (isOwnMessage) {
            displayPseudo = 'Vous';
        }

        // Bouton de suppression direct (visible uniquement pour ses propres messages)
        let deleteButtonHtml = '';
        if (isOwnMessage) {
            deleteButtonHtml = `
                <button type="button" class="delete-msg-btn" data-id="${msg.id_message}" title="Supprimer" style="width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center; background:#e74c3c; color:white; border:none; border-radius:4px; cursor:pointer; margin-left:0.5rem; font-size:1.1rem;">
                    <i class="fas fa-trash-alt"></i>
                </button>
            `;
        }

        return `
            <div class="message" data-msg-id="${msg.id_message}" style="${extraStyle}">
                <div style="display:flex;align-items:center;gap:0.5rem;">
                    <img src="${avatarUrl}" alt="Avatar" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                    <strong>${displayPseudo}</strong>
                    <small>${dateStr}</small>
                    ${deleteButtonHtml}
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

    // ---------- Délégation d'événement pour la suppression de messages ----------
    messagesContainer.addEventListener('click', function (e) {
        const deleteBtn = e.target.closest('.delete-msg-btn');
        if (!deleteBtn) return;

        e.preventDefault();
        e.stopPropagation();

        const msgId = deleteBtn.getAttribute('data-id');
        if (!msgId) return;

        const formData = new FormData();
        formData.append('id_message', msgId);

        fetch('../actions/delete_message.php', {
            method: 'POST',
            body: formData
        })
        .then(function (response) {
            if (!response.ok) throw new Error('Erreur réseau');
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                // Supprimer visuellement le message du DOM
                const messageDiv = deleteBtn.closest('.message');
                if (messageDiv) {
                    const msgIdNum = parseInt(msgId);
                    displayedMessageIds.delete(msgIdNum);
                    messageDiv.remove();
                }
            } else {
                alert(data.message || 'Erreur lors de la suppression.');
            }
        })
        .catch(function (err) {
            console.error('Erreur suppression message:', err);
            alert('Erreur de connexion.');
        });
    });

    // ---------- Polling toutes les 2 secondes ----------
    setInterval(chargerMessages, 2000);

    // Premier chargement (contact initial) 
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
