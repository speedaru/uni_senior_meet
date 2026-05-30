-- ==========================================================
-- Script de création de la base de données Old Dating (Seniors)
-- SGBD : PostgreSQL
-- ==========================================================

-- 1. NETTOYAGE (Drop if exists pour relancer le script proprement lors des tests)
DROP TABLE IF EXISTS message_chat CASCADE;
DROP TABLE IF EXISTS evenement_prive CASCADE;
DROP TABLE IF EXISTS participer CASCADE;
DROP TABLE IF EXISTS evenement_public CASCADE;
DROP TABLE IF EXISTS utilisateur CASCADE;

DROP TYPE IF EXISTS statut_chat_enum CASCADE;
DROP TYPE IF EXISTS role_user_enum CASCADE;
DROP TYPE IF EXISTS type_evt_public_enum CASCADE;
DROP TYPE IF EXISTS type_evt_prive_enum CASCADE;
DROP TYPE IF EXISTS type_message_enum CASCADE;

-- ==========================================================
-- 2. CRÉATION DES TYPES ENUMÉRÉS (Sécurité de saisie)
-- ==========================================================
CREATE TYPE statut_chat_enum AS ENUM ('en ligne', 'absent', 'ne pas déranger', 'hors ligne');
CREATE TYPE role_user_enum AS ENUM ('senior', 'admin');
CREATE TYPE type_evt_public_enum AS ENUM ('rencontre', 'chant', 'musique', 'danse', 'cartes', 'autre');
CREATE TYPE type_evt_prive_enum AS ENUM ('rdv', 'anniversaire', 'autre');
CREATE TYPE type_message_enum AS ENUM ('standard', 'anniversaire', 'fetes');

-- ==========================================================
-- 3. CRÉATION DES TABLES
-- ==========================================================

CREATE TABLE utilisateur (
    id_user SERIAL PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    num_tel VARCHAR(15) NOT NULL,
    pseudo VARCHAR(50) UNIQUE NOT NULL,
    avatar VARCHAR(255) DEFAULT 'default_avatar.png',
    statut_chat statut_chat_enum DEFAULT 'hors ligne',
    mdp_hash VARCHAR(255) NOT NULL,
    role_user role_user_enum DEFAULT 'senior',
    date_derniere_connexion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE evenement_public (
    id_evenement SERIAL PRIMARY KEY,
    titre VARCHAR(100) NOT NULL,
    description TEXT,
    date_heure_debut TIMESTAMP NOT NULL,
    type_evt type_evt_public_enum NOT NULL
);

-- Table d'association entre utilisateurs et évènements publics (Inscriptions)
CREATE TABLE participer (
    id_user INTEGER REFERENCES utilisateur(id_user) ON DELETE CASCADE,
    id_evenement INTEGER REFERENCES evenement_public(id_evenement) ON DELETE CASCADE,
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_user, id_evenement)
);

-- Agenda privé rattaché à un utilisateur spécifique
CREATE TABLE evenement_prive (
    id_evt_prive SERIAL PRIMARY KEY,
    id_user INTEGER NOT NULL REFERENCES utilisateur(id_user) ON DELETE CASCADE,
    titre VARCHAR(100) NOT NULL,
    date_heure TIMESTAMP NOT NULL,
    type_evt_prive type_evt_prive_enum NOT NULL
);

-- Gestion du Chat avec contrainte bloquant l'envoi de messages à soi-même
CREATE TABLE message_chat (
    id_message SERIAL PRIMARY KEY,
    id_expediteur INTEGER NOT NULL REFERENCES utilisateur(id_user) ON DELETE CASCADE,
    id_destinataire INTEGER NOT NULL REFERENCES utilisateur(id_user) ON DELETE CASCADE,
    contenu TEXT NOT NULL,
    date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    type_message type_message_enum DEFAULT 'standard',
    CONSTRAINT no_self_message CHECK (id_expediteur <> id_destinataire)
);

-- ==========================================================
-- 4. JEU D'ESSAI (INSERTIONS)
-- ==========================================================

-- Insertion d'un Admin et de 2 Seniors 
-- (Le mdp_hash correspond à "password123" généré via password_hash() en bcrypt)
INSERT INTO utilisateur (nom, prenom, email, num_tel, pseudo, avatar, statut_chat, mdp_hash, role_user) VALUES
('Admin', 'Super', 'test@gmail.com', '0600000000', 'admin_master', 'admin.png', 'en ligne', '$2y$10$e0MYzXy..6L.88H1L7L9e.lE5QO.mX5I.mX5I.mX5I.mX5I.mX5I.', 'admin'),
('Dubois', 'Marcel', 'test123@gmail.com', '0611223344', 'MarcelD', 'marcel.png', 'en ligne', '$2y$10$e0MYzXy..6L.88H1L7L9e.lE5QO.mX5I.mX5I.mX5I.mX5I.mX5I.', 'senior'),
('Martin', 'Josiane', 'test77@gmail.com', '0699887766', 'Jojo75', 'josiane.png', 'absent', '$2y$10$e0MYzXy..6L.88H1L7L9e.lE5QO.mX5I.mX5I.mX5I.mX5I.mX5I.', 'senior');

-- Insertion d'évènements publics au calendrier
INSERT INTO evenement_public (titre, description, date_heure_debut, type_evt) VALUES
('Après-midi belote', 'Tournoi amical de belote avec goûter et boissons.', '2026-06-05 14:00:00', 'cartes'),
('Thé dansant', 'Rencontre et danse de salon à la salle municipale.', '2026-06-10 15:00:00', 'danse');

-- Inscription des seniors aux évènements
INSERT INTO participer (id_user, id_evenement) VALUES
(2, 1), -- Marcel s'inscrit à la belote
(3, 1), -- Josiane s'inscrit à la belote
(2, 2); -- Marcel s'inscrit au thé dansant

-- Ajout d'un évènement dans l'agenda privé de Josiane
INSERT INTO evenement_prive (id_user, titre, date_heure, type_evt_prive) VALUES
(3, 'Rendez-vous médecin', '2026-06-08 09:30:00', 'rdv');

-- Échange de messages dans le chat (Marcel et Josiane)
INSERT INTO message_chat (id_expediteur, id_destinataire, contenu, type_message) VALUES
(2, 3, 'Bonjour Josiane, tu viens bien à la belote vendredi ?', 'standard'),
(3, 2, 'Oui Marcel, avec grand plaisir !', 'standard'),
(2, 3, 'Joyeux anniversaire Josiane, passe une très belle journée !', 'anniversaire');
