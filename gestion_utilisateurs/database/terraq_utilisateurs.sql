-- =========================================================
--  TERRAQ - Module Gestion des utilisateurs
--  Base de données : terraq_utilisateurs
--  Import : phpMyAdmin > Importer > ce fichier
--  Mot de passe de TOUS les comptes de démo : Terraq@2026
-- =========================================================

SET NAMES utf8mb4; -- les accents sont lus correctement à l'import

DROP DATABASE IF EXISTS terraq_utilisateurs;
CREATE DATABASE terraq_utilisateurs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terraq_utilisateurs;

-- ---------------------------------------------------------
-- Rôle : groupe d'utilisateurs avec les mêmes droits
-- systeme = 1 : rôle de base, ne peut pas être supprimé
-- accesBackOffice = 1 : peut entrer dans l'administration
-- ---------------------------------------------------------
CREATE TABLE role (
    idRole           INT AUTO_INCREMENT PRIMARY KEY,
    code             VARCHAR(30)  NOT NULL UNIQUE,
    nom              VARCHAR(50)  NOT NULL UNIQUE,
    description      VARCHAR(255) NOT NULL,
    couleur          CHAR(7)      NOT NULL DEFAULT '#15803D',
    accesBackOffice  TINYINT(1)   NOT NULL DEFAULT 0,
    systeme          TINYINT(1)   NOT NULL DEFAULT 0,
    dateCreation     DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Permission : une action précise de l'application
-- ---------------------------------------------------------
CREATE TABLE permission (
    idPermission  INT AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(50)  NOT NULL UNIQUE,
    libelle       VARCHAR(120) NOT NULL,
    groupe        VARCHAR(40)  NOT NULL
) ENGINE=InnoDB;

-- Table d'association : quelles permissions a chaque rôle (N-N)
CREATE TABLE role_permission (
    idRole        INT NOT NULL,
    idPermission  INT NOT NULL,
    PRIMARY KEY (idRole, idPermission),
    CONSTRAINT fk_rp_role FOREIGN KEY (idRole) REFERENCES role(idRole) ON DELETE CASCADE,
    CONSTRAINT fk_rp_permission FOREIGN KEY (idPermission) REFERENCES permission(idPermission) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Utilisateur : appartient à UN rôle (jointure utilisateur.idRole -> role.idRole)
-- statut : actif / en_attente (compte agriculteur à valider) / bloque
-- ---------------------------------------------------------
CREATE TABLE utilisateur (
    idUtilisateur      INT AUTO_INCREMENT PRIMARY KEY,
    idRole             INT NOT NULL,
    nom                VARCHAR(50)  NOT NULL,
    prenom             VARCHAR(50)  NOT NULL,
    email              VARCHAR(120) NOT NULL UNIQUE,
    motDePasse         VARCHAR(255) NOT NULL,
    telephone          VARCHAR(20)  DEFAULT NULL,
    ville              VARCHAR(60)  DEFAULT NULL,
    bio                VARCHAR(255) DEFAULT NULL,
    avatar             VARCHAR(255) DEFAULT NULL,
    statut             ENUM('actif','en_attente','bloque') NOT NULL DEFAULT 'actif',
    tentativesEchouees INT NOT NULL DEFAULT 0,
    bloqueJusqua       DATETIME DEFAULT NULL,
    resetToken         VARCHAR(64)  DEFAULT NULL,
    resetExpire        DATETIME DEFAULT NULL,
    derniereConnexion  DATETIME DEFAULT NULL,
    dateInscription    DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_utilisateur_role FOREIGN KEY (idRole) REFERENCES role(idRole) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Journal des connexions (réussies et échouées)
-- ---------------------------------------------------------
CREATE TABLE journal_connexion (
    idJournal      INT AUTO_INCREMENT PRIMARY KEY,
    idUtilisateur  INT DEFAULT NULL,
    email          VARCHAR(120) NOT NULL,
    succes         TINYINT(1)   NOT NULL,
    motif          VARCHAR(80)  NOT NULL,
    ip             VARCHAR(45)  NOT NULL,
    navigateur     VARCHAR(120) NOT NULL,
    dateConnexion  DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_journal_utilisateur FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(idUtilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================================================
--  Données de démonstration
-- =========================================================
INSERT INTO role (code, nom, description, couleur, accesBackOffice, systeme) VALUES
('ADMIN',       'Administrateur', 'Gère toute la plateforme : utilisateurs, rôles et sécurité.',          '#14532D', 1, 1),
('MODERATEUR',  'Modérateur',     'Valide les comptes, bloque les abus et suit les connexions.',           '#1D4ED8', 1, 1),
('AGRICULTEUR', 'Agriculteur',    'Vend sa récolte sur TERRAQ et reçoit de l''aide pour son exploitation.', '#A16207', 0, 1),
('CLIENT',      'Client',         'Achète les produits des agriculteurs tunisiens.',                       '#0E7490', 0, 1),
('CONSEILLER',  'Conseiller agricole', 'Accompagne les agriculteurs avec des conseils.',                   '#7C3AED', 0, 0);

INSERT INTO permission (code, libelle, groupe) VALUES
('dashboard.voir',      'Voir le tableau de bord',                 'Administration'),
('utilisateurs.voir',   'Voir la liste des utilisateurs',          'Administration'),
('utilisateurs.gerer',  'Ajouter, modifier, bloquer, supprimer',   'Administration'),
('roles.gerer',         'Gérer les rôles et les permissions',      'Administration'),
('journal.voir',        'Voir le journal des connexions',          'Administration'),
('profil.modifier',     'Modifier son profil',                     'Espace personnel'),
('boutique.acheter',    'Acheter sur la boutique TERRAQ',          'Plateforme'),
('boutique.vendre',     'Vendre sa récolte',                       'Plateforme'),
('conseils.demander',   'Demander un conseil agricole',            'Plateforme'),
('conseils.repondre',   'Répondre aux demandes de conseil',        'Plateforme');

-- ADMIN : toutes les permissions
INSERT INTO role_permission (idRole, idPermission) SELECT 1, idPermission FROM permission;
-- MODERATEUR
INSERT INTO role_permission (idRole, idPermission) SELECT 2, idPermission FROM permission
    WHERE code IN ('dashboard.voir','utilisateurs.voir','utilisateurs.gerer','journal.voir','profil.modifier');
-- AGRICULTEUR
INSERT INTO role_permission (idRole, idPermission) SELECT 3, idPermission FROM permission
    WHERE code IN ('profil.modifier','boutique.acheter','boutique.vendre','conseils.demander');
-- CLIENT
INSERT INTO role_permission (idRole, idPermission) SELECT 4, idPermission FROM permission
    WHERE code IN ('profil.modifier','boutique.acheter');
-- CONSEILLER
INSERT INTO role_permission (idRole, idPermission) SELECT 5, idPermission FROM permission
    WHERE code IN ('profil.modifier','conseils.repondre');

-- Mot de passe de tous les comptes : Terraq@2026
SET @mdp = '$2y$10$mdshDDyb8pM1kGw8icTWqeRyTIIitNbV0i0FcAYeKbyF4ZdJoabOS';

INSERT INTO utilisateur (idRole, nom, prenom, email, motDePasse, telephone, ville, bio, statut, derniereConnexion, dateInscription) VALUES
(1, 'Ben Salah',  'Ala',      'admin@terraq.tn',       @mdp, '22 100 200', 'Tunis',   'Administrateur de la plateforme TERRAQ.',      'actif',      DATE_SUB(NOW(), INTERVAL 2 HOUR),  DATE_SUB(NOW(), INTERVAL 60 DAY)),
(2, 'Rabie',      'Rayen',    'moderateur@terraq.tn',  @mdp, '55 300 400', 'Ariana',  'Je valide les nouveaux comptes agriculteurs.', 'actif',      DATE_SUB(NOW(), INTERVAL 1 DAY),   DATE_SUB(NOW(), INTERVAL 45 DAY)),
(3, 'Ben Ali',    'Ahmed',    'ahmed@terraq.tn',       @mdp, '98 111 222', 'Sfax',    'Oléiculteur, ferme Zitouna depuis 1998.',      'actif',      DATE_SUB(NOW(), INTERVAL 3 DAY),   DATE_SUB(NOW(), INTERVAL 40 DAY)),
(3, 'Trabelsi',   'Salma',    'salma@terraq.tn',       @mdp, '50 222 333', 'Nabeul',  'Maraîchère bio au Cap Bon.',                   'actif',      DATE_SUB(NOW(), INTERVAL 5 HOUR),  DATE_SUB(NOW(), INTERVAL 30 DAY)),
(3, 'Gharbi',     'Youssef',  'youssef@terraq.tn',     @mdp, '97 444 555', 'Tozeur',  NULL,                                           'en_attente', NULL,                              DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'Hamdi',      'Nour',     'nour@terraq.tn',        @mdp, '23 666 777', 'Béja',    NULL,                                           'en_attente', NULL,                              DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(4, 'Jlassi',     'Mariem',   'mariem@mail.tn',        @mdp, '20 123 456', 'Tunis',   'J''achète local pour toute la famille.',       'actif',      DATE_SUB(NOW(), INTERVAL 6 HOUR),  DATE_SUB(NOW(), INTERVAL 20 DAY)),
(4, 'Saidi',      'Karim',    'karim@mail.tn',         @mdp, '50 987 654', 'Sousse',  NULL,                                           'actif',      DATE_SUB(NOW(), INTERVAL 2 DAY),   DATE_SUB(NOW(), INTERVAL 12 DAY)),
(4, 'Mansour',    'Ines',     'ines@mail.tn',          @mdp, '97 222 333', 'Sfax',    NULL,                                           'actif',      DATE_SUB(NOW(), INTERVAL 4 DAY),   DATE_SUB(NOW(), INTERVAL 6 DAY)),
(4, 'Kefi',       'Sami',     'sami@mail.tn',          @mdp, '21 555 444', 'Monastir',NULL,                                           'bloque',     DATE_SUB(NOW(), INTERVAL 9 DAY),   DATE_SUB(NOW(), INTERVAL 15 DAY)),
(5, 'Boubakri',   'Bacem',    'bacem@terraq.tn',       @mdp, '58 777 888', 'Kairouan','Ingénieur agronome, conseils en irrigation.',  'actif',      DATE_SUB(NOW(), INTERVAL 1 DAY),   DATE_SUB(NOW(), INTERVAL 25 DAY)),
(4, 'Selmi',      'Amira',    'amira@mail.tn',         @mdp, '29 888 999', 'Bizerte', NULL,                                           'actif',      NULL,                              DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO journal_connexion (idUtilisateur, email, succes, motif, ip, navigateur, dateConnexion) VALUES
(1,    'admin@terraq.tn',      1, 'Connexion réussie',      '127.0.0.1', 'Chrome',  DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(4,    'salma@terraq.tn',      1, 'Connexion réussie',      '127.0.0.1', 'Firefox', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(7,    'mariem@mail.tn',       1, 'Connexion réussie',      '127.0.0.1', 'Chrome',  DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(10,   'sami@mail.tn',         0, 'Compte bloqué',          '127.0.0.1', 'Edge',    DATE_SUB(NOW(), INTERVAL 8 HOUR)),
(NULL, 'inconnu@mail.tn',      0, 'E-mail inconnu',         '127.0.0.1', 'Chrome',  DATE_SUB(NOW(), INTERVAL 20 HOUR)),
(2,    'moderateur@terraq.tn', 1, 'Connexion réussie',      '127.0.0.1', 'Chrome',  DATE_SUB(NOW(), INTERVAL 1 DAY)),
(11,   'bacem@terraq.tn',      1, 'Connexion réussie',      '127.0.0.1', 'Safari',  DATE_SUB(NOW(), INTERVAL 1 DAY)),
(8,    'karim@mail.tn',        0, 'Mot de passe incorrect', '127.0.0.1', 'Chrome',  DATE_SUB(NOW(), INTERVAL 2 DAY)),
(8,    'karim@mail.tn',        1, 'Connexion réussie',      '127.0.0.1', 'Chrome',  DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3,    'ahmed@terraq.tn',      1, 'Connexion réussie',      '127.0.0.1', 'Firefox', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(9,    'ines@mail.tn',         1, 'Connexion réussie',      '127.0.0.1', 'Chrome',  DATE_SUB(NOW(), INTERVAL 4 DAY)),
(10,   'sami@mail.tn',         1, 'Connexion réussie',      '127.0.0.1', 'Edge',    DATE_SUB(NOW(), INTERVAL 9 DAY));
