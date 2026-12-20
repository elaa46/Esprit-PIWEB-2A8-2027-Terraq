-- =========================================================
-- TERRAQ : script d'INTÉGRATION de toutes les bases de données
-- phpMyAdmin → Importer → ce fichier (une seule fois suffit).
-- Les comptes et les rôles de TOUS les modules sont dans terraq_utilisateurs (module Utilisateurs).
-- Mot de passe de tous les comptes de démonstration : Terraq@2026
-- Ce script enchaîne les scripts de chaque module, sans les modifier :
--   • Utilisateurs (gestion_utilisateurs) — LES COMPTES COMMUNS ← gestion_utilisateurs/database/terraq_utilisateurs.sql
--   • Catalogue (produit_et_categorie) ← produit_et_categorie/database/terraq_catalogue.sql
--   • Boutique (vente_et_ecommerce) ← vente_et_ecommerce/database/terraq_market.sql
--   • Pratiques durables (agriculture_durable) ← agriculture_durable/database/agriculture_durable.sql
--   • Gestion des exploitations (gestion_agricole) ← gestion_agricole/database/gestion_agricole.sql
--   • Registre des récoltes (registre_recoltes) ← registre_recoltes/database/terraq_recoltes.sql
--   • Location de matériel (location_materiel) ← location_materiel/database/terraq_location.sql
--   • Blog : tables ← blog (article-type)/database/schema.sql
--   • Blog : 5 articles d'exemple ← blog (article-type)/database/blog-exemples.sql
-- =========================================================


-- #########################################################
-- Utilisateurs (gestion_utilisateurs) — LES COMPTES COMMUNS
-- (copie de gestion_utilisateurs/database/terraq_utilisateurs.sql)
-- #########################################################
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


-- #########################################################
-- Catalogue (produit_et_categorie)
-- (copie de produit_et_categorie/database/terraq_catalogue.sql)
-- #########################################################
-- =========================================================
--  TERRAQ - Module Produits & Catégories
--  Base de données : terraq_catalogue
--  Import : phpMyAdmin > Importer > ce fichier
-- =========================================================

SET NAMES utf8mb4; -- les accents sont lus correctement à l'import

DROP DATABASE IF EXISTS terraq_catalogue;
CREATE DATABASE terraq_catalogue CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terraq_catalogue;

-- ---------------------------------------------------------
-- Catégorie : famille de produits agricoles
-- couleur = couleur d'accent utilisée dans l'interface
-- ---------------------------------------------------------
CREATE TABLE categorie (
    idCategorie   INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(60)  NOT NULL UNIQUE,
    description   VARCHAR(255) NOT NULL,
    image         VARCHAR(255) NOT NULL DEFAULT 'marche.jpg',
    couleur       CHAR(7)      NOT NULL DEFAULT '#15803D',
    dateCreation  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Produit : appartient à UNE catégorie
-- moisDebut / moisFin = période de saison (1 = janvier ... 12 = décembre)
-- ---------------------------------------------------------
CREATE TABLE produit (
    idProduit    INT AUTO_INCREMENT PRIMARY KEY,
    idCategorie  INT NOT NULL,
    nom          VARCHAR(100) NOT NULL,
    description  TEXT NOT NULL,
    prix         DECIMAL(10,2) NOT NULL,
    unite        VARCHAR(20)  NOT NULL DEFAULT 'kg',
    stock        INT NOT NULL DEFAULT 0,
    image        VARCHAR(255) NOT NULL DEFAULT 'marche.jpg',
    origine      VARCHAR(60)  NOT NULL,
    moisDebut    TINYINT NOT NULL DEFAULT 1,
    moisFin      TINYINT NOT NULL DEFAULT 12,
    bio          TINYINT(1) NOT NULL DEFAULT 0,
    visible      TINYINT(1) NOT NULL DEFAULT 1,
    dateAjout    DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_produit_categorie FOREIGN KEY (idCategorie)
        REFERENCES categorie(idCategorie) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_mois CHECK (moisDebut BETWEEN 1 AND 12 AND moisFin BETWEEN 1 AND 12),
    CONSTRAINT chk_prix CHECK (prix > 0 AND stock >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- users : comptes du module (atelier "Sessions et Sécurité")
-- role = 'admin' -> BackOffice, 'user' -> FrontOffice
-- le mot de passe est stocké haché avec password_hash() (jamais en clair)
-- ---------------------------------------------------------
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
--  Données de démonstration
-- =========================================================

-- Comptes de démo : admin@terraq.tn / Admin@2026  et  user@terraq.tn / User@2026
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@terraq.tn', '$2y$10$kxQJkxFXKf9d8PFtVjmVwu2TVK4qZFfTH8SOc4.1q1gmFmCFx1GQa', 'admin'),
('amira', 'user@terraq.tn',  '$2y$10$HgXphauMGhxkoS6sXe9cqes19qV60jnIvSTToZJhlrqnLhETrGrfe', 'user');

INSERT INTO categorie (nom, description, image, couleur) VALUES
('Fruits',               'Fruits de saison cueillis à maturité dans les vergers tunisiens.',        'fraises.jpg',     '#C2410C'),
('Légumes',              'Légumes frais du Cap Bon, du Nord-Ouest et des oasis.',                  'tomates.jpg',     '#15803D'),
('Huiles & Miel',        'Huile d''olive extra vierge et miels de montagne.',                      'huile-olive.jpg', '#A16207'),
('Céréales & Graines',   'Blé dur, orge et graines pour le couscous et le pain maison.',           'ble.jpg',         '#B45309'),
('Épices & Fruits secs', 'Épices moulues à la main, amandes et fruits secs.',                      'epices.jpg',      '#9F1239'),
('Œufs & Produits fermiers', 'Œufs de poules élevées en plein air et produits de la ferme.',     'oeufs.jpg',       '#0E7490');

INSERT INTO produit (idCategorie, nom, description, prix, unite, stock, image, origine, moisDebut, moisFin, bio, dateAjout) VALUES
(1, 'Fraises de Nabeul',        'Fraises parfumées et sucrées, vendues en barquette de 500 g.',            6.00, 'barquette', 45, 'fraises.jpg',         'Nabeul',      3, 6,  1, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(1, 'Clémentines du Cap Bon',   'Clémentines sans pépins, très juteuses, idéales au petit-déjeuner.',      2.90, 'kg',        110, 'clementines.jpg',    'Nabeul',      11, 2, 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 'Pastèque',                 'Grosse pastèque rafraîchissante d''environ 6 kg.',                        9.00, 'pièce',     20, 'pasteque.jpg',        'Kairouan',    6, 9,  0, DATE_SUB(NOW(), INTERVAL 40 DAY)),
(1, 'Pommes rouges',            'Pommes croquantes de Sbiba, parfaites à croquer ou en tarte.',            4.50, 'kg',        8,  'pommes.jpg',          'Kasserine',   8, 11, 0, DATE_SUB(NOW(), INTERVAL 12 DAY)),
(1, 'Poires',                   'Poires fondantes et parfumées du Nord-Ouest.',                            5.20, 'kg',        35, 'poires.jpg',          'Jendouba',    7, 10, 0, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(1, 'Citrons',                  'Citrons juteux, riches en jus, cueillis à la main.',                      3.00, 'kg',        90, 'citrons.jpg',         'Nabeul',      11, 4, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 'Tomates en grappe',        'Tomates cueillies à maturité, idéales pour salades et sauces.',           2.80, 'kg',        150, 'tomates.jpg',        'Sidi Bouzid', 5, 10, 0, DATE_SUB(NOW(), INTERVAL 25 DAY)),
(2, 'Poivrons mélangés',        'Poivrons rouges, jaunes et verts, croquants et sucrés.',                  3.50, 'kg',        80, 'poivrons.jpg',        'Nabeul',      6, 10, 1, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(2, 'Carottes',                 'Carottes sucrées et croquantes, cultivées sans pesticides.',              1.60, 'kg',        120, 'carottes.jpg',       'Manouba',     1, 12, 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'Épinards frais',           'Bottes d''épinards récoltées le matin même.',                              1.80, 'botte',     6,  'epinards.jpg',        'Ariana',      10, 4, 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2, 'Pommes de terre',          'Pommes de terre nouvelles, polyvalentes en cuisine.',                     1.40, 'kg',        250, 'pommes-de-terre.jpg','Jendouba',    1, 12, 0, DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2, 'Oignons rouges',           'Oignons rouges doux, parfaits crus en salade.',                           1.90, 'kg',        140, 'oignons.jpg',        'Ben Arous',   3, 8,  0, DATE_SUB(NOW(), INTERVAL 35 DAY)),
(3, 'Huile d''olive extra vierge', 'Huile pressée à froid, récolte de cette saison. Goût fruité et légèrement piquant.', 28.00, 'litre', 60, 'huile-olive.jpg', 'Sfax', 11, 2, 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3, 'Miel de thym',             'Miel pur de thym récolté dans les montagnes. Pot de 500 g.',              35.00, 'pot',      0,  'miel.jpg',            'Siliana',     5, 8,  1, DATE_SUB(NOW(), INTERVAL 50 DAY)),
(4, 'Blé dur',                  'Blé dur local pour couscous et pain maison, vendu en sac.',               3.20, 'kg',        300, 'ble.jpg',            'Béja',        6, 8,  0, DATE_SUB(NOW(), INTERVAL 60 DAY)),
(5, 'Mélange d''épices',        'Tabel, carvi, piment et curcuma moulus maison.',                          12.00, 'sachet',   50, 'epices.jpg',          'Nabeul',      1, 12, 0, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(5, 'Amandes de Sfax',          'Amandes décortiquées et séchées au soleil.',                              42.00, 'kg',       25, 'amandes.jpg',         'Sfax',        8, 10, 0, DATE_SUB(NOW(), INTERVAL 22 DAY)),
(5, 'Fruits secs mélangés',     'Noix, noisettes, pistaches et amandes.',                                  38.00, 'kg',       15, 'noix.jpg',            'Kasserine',   9, 12, 0, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(6, 'Œufs fermiers',            'Œufs de poules élevées en plein air, plateau de 30.',                     14.50, 'plateau',  40, 'oeufs.jpg',           'Manouba',     1, 12, 1, DATE_SUB(NOW(), INTERVAL 10 DAY));


-- #########################################################
-- Boutique (vente_et_ecommerce)
-- (copie de vente_et_ecommerce/database/terraq_market.sql)
-- #########################################################
-- =========================================================
--  TERRAQ - Module Vente & E-Commerce
--  Base de données : terraq_market
--  Import : phpMyAdmin > Importer > ce fichier
-- =========================================================

SET NAMES utf8mb4; -- les accents sont lus correctement à l'import

DROP DATABASE IF EXISTS terraq_market;
CREATE DATABASE terraq_market CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terraq_market;

-- ---------------------------------------------------------
-- Vendeurs (agriculteurs qui vendent sur la plateforme)
-- ---------------------------------------------------------
CREATE TABLE vendeur (
    idVendeur     INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(80)  NOT NULL,
    ferme         VARCHAR(100) NOT NULL,
    ville         VARCHAR(60)  NOT NULL,
    email         VARCHAR(120) NOT NULL UNIQUE,
    motDePasse    VARCHAR(255) NOT NULL,
    telephone     VARCHAR(20)  DEFAULT NULL,
    dateInscription DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Produits = offres publiées par les vendeurs
-- ---------------------------------------------------------
CREATE TABLE produit (
    idProduit    INT AUTO_INCREMENT PRIMARY KEY,
    idVendeur    INT NOT NULL,
    nom          VARCHAR(100) NOT NULL,
    categorie    ENUM('Fruits','Légumes','Huiles & Miel','Céréales','Épicerie','Œufs & Laitiers') NOT NULL,
    description  TEXT,
    prix         DECIMAL(10,2) NOT NULL,
    unite        VARCHAR(20) NOT NULL DEFAULT 'kg',
    stock        INT NOT NULL DEFAULT 0,
    image        VARCHAR(255) DEFAULT 'marche.jpg',
    bio          TINYINT(1) NOT NULL DEFAULT 0,
    actif        TINYINT(1) NOT NULL DEFAULT 1,
    dateAjout    DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_produit_vendeur FOREIGN KEY (idVendeur) REFERENCES vendeur(idVendeur) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- E-Commerce : commandes passées par les clients
-- ---------------------------------------------------------
CREATE TABLE commande (
    idCommande        INT AUTO_INCREMENT PRIMARY KEY,
    reference         VARCHAR(20) NOT NULL UNIQUE,
    nomClient         VARCHAR(100) NOT NULL,
    emailClient       VARCHAR(120) NOT NULL,
    telephoneClient   VARCHAR(20)  NOT NULL,
    adresseLivraison  VARCHAR(255) NOT NULL,
    ville             VARCHAR(60)  NOT NULL,
    modePaiement      ENUM('Paiement à la livraison','Carte bancaire','Virement bancaire','D17 / e-Dinar') NOT NULL, -- carte : simulation, aucun numéro de carte n'est enregistré
    sousTotal         DECIMAL(10,2) NOT NULL,
    fraisLivraison    DECIMAL(10,2) NOT NULL DEFAULT 0,
    total             DECIMAL(10,2) NOT NULL,
    statutCommande    ENUM('En attente','Confirmée','Expédiée','Livrée','Annulée') NOT NULL DEFAULT 'En attente',
    dateCommande      DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Ventes : une ligne par produit vendu dans une commande
-- (c'est ce que le vendeur suit dans son espace)
-- ---------------------------------------------------------
CREATE TABLE vente (
    idVente      INT AUTO_INCREMENT PRIMARY KEY,
    idCommande   INT NOT NULL,
    idProduit    INT NOT NULL,
    idVendeur    INT NOT NULL,
    quantite     INT NOT NULL,
    prixUnitaire DECIMAL(10,2) NOT NULL,
    montant      DECIMAL(10,2) NOT NULL,
    statutVente  ENUM('En attente','Confirmée','Livrée','Annulée') NOT NULL DEFAULT 'En attente',
    dateVente    DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vente_commande FOREIGN KEY (idCommande) REFERENCES commande(idCommande) ON DELETE CASCADE,
    CONSTRAINT fk_vente_produit  FOREIGN KEY (idProduit)  REFERENCES produit(idProduit)  ON DELETE CASCADE,
    CONSTRAINT fk_vente_vendeur  FOREIGN KEY (idVendeur)  REFERENCES vendeur(idVendeur)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- users : comptes du module (atelier "Sessions et Sécurité")
-- role = 'admin' -> BackOffice, 'user' -> FrontOffice
-- mot de passe haché avec password_hash() (jamais en clair)
-- ---------------------------------------------------------
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
--  Données de démonstration
-- =========================================================

-- Comptes : admin@terraq.tn / Admin@2026 ; karim@mail.tn / User@2026 (il retrouve ses commandes dans "Mon espace")
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@terraq.tn', '$2y$10$kxQJkxFXKf9d8PFtVjmVwu2TVK4qZFfTH8SOc4.1q1gmFmCFx1GQa', 'admin'),
('karim', 'karim@mail.tn',   '$2y$10$HgXphauMGhxkoS6sXe9cqes19qV60jnIvSTToZJhlrqnLhETrGrfe', 'user');
INSERT INTO vendeur (nom, ferme, ville, email, motDePasse, telephone) VALUES
('Ahmed Ben Ali',   'Ferme Zitouna',      'Sfax',     'ahmed@terraq.tn',  '$2y$10$XfjV5pKPA9nemNXLXQx6ieazfiTmaLV0duRV3w69veSPM22fWfsa2', '22 111 222'),
('Salma Trabelsi',  'Les Jardins de Salma','Nabeul',  'salma@terraq.tn',  '$2y$10$XfjV5pKPA9nemNXLXQx6ieazfiTmaLV0duRV3w69veSPM22fWfsa2', '55 333 444'),
('Youssef Gharbi',  'Domaine Oasis',      'Tozeur',   'youssef@terraq.tn','$2y$10$XfjV5pKPA9nemNXLXQx6ieazfiTmaLV0duRV3w69veSPM22fWfsa2', '98 555 666');

INSERT INTO produit (idVendeur, nom, categorie, description, prix, unite, stock, image, bio) VALUES
(1, 'Huile d''olive extra vierge', 'Huiles & Miel', 'Huile d''olive pressée à froid, récolte de cette saison. Goût fruité et légèrement piquant.', 28.00, 'litre', 60, 'huile-olive.jpg', 1),
(1, 'Amandes de Sfax',            'Épicerie',      'Amandes décortiquées, séchées au soleil. Parfaites pour la pâtisserie.', 42.00, 'kg', 25, 'amandes.jpg', 0),
(1, 'Blé dur',                    'Céréales',      'Blé dur local pour couscous et pain maison. Vendu en sac.', 3.20, 'kg', 300, 'ble.jpg', 0),
(1, 'Œufs fermiers',              'Œufs & Laitiers','Œufs de poules élevées en plein air. Plateau de 30.', 14.50, 'plateau', 40, 'oeufs.jpg', 1),
(2, 'Tomates en grappe',          'Légumes',       'Tomates du Cap Bon cueillies à maturité, idéales pour salades et sauces.', 2.80, 'kg', 150, 'tomates.jpg', 0),
(2, 'Poivrons mélangés',          'Légumes',       'Poivrons rouges, jaunes et verts, croquants et sucrés.', 3.50, 'kg', 80, 'poivrons.jpg', 1),
(2, 'Fraises de Nabeul',          'Fruits',        'Fraises parfumées, barquette de 500 g.', 6.00, 'barquette', 45, 'fraises.jpg', 1),
(2, 'Épinards frais',             'Légumes',       'Bottes d''épinards fraîchement récoltées le matin.', 1.80, 'botte', 70, 'epinards.jpg', 1),
(2, 'Carottes',                   'Légumes',       'Carottes sucrées et croquantes, cultivées sans pesticides.', 1.60, 'kg', 120, 'carottes.jpg', 1),
(2, 'Citrons',                    'Fruits',        'Citrons juteux du Cap Bon.', 3.00, 'kg', 90, 'citrons.jpg', 0),
(3, 'Miel de thym',               'Huiles & Miel', 'Miel pur de thym récolté dans les montagnes. Pot de 500 g.', 35.00, 'pot', 30, 'miel.jpg', 1),
(3, 'Clémentines du Cap Bon',     'Fruits',        'Clémentines sans pépins, très sucrées.', 2.90, 'kg', 110, 'clementines.jpg', 0),
(3, 'Pastèque',                   'Fruits',        'Grosse pastèque rafraîchissante, environ 6 kg.', 9.00, 'pièce', 20, 'pasteque.jpg', 0),
(3, 'Mélange d''épices',          'Épicerie',      'Tabel, carvi, piment et curcuma moulus maison.', 12.00, 'sachet', 50, 'epices.jpg', 0),
(3, 'Fruits secs mélangés',       'Épicerie',      'Noix, noisettes, pistaches et amandes.', 38.00, 'kg', 15, 'noix.jpg', 0),
(2, 'Pommes de terre',            'Légumes',       'Pommes de terre nouvelles, polyvalentes en cuisine.', 1.40, 'kg', 250, 'pommes-de-terre.jpg', 0),
(2, 'Oignons rouges',             'Légumes',       'Oignons rouges doux, parfaits crus en salade.', 1.90, 'kg', 140, 'oignons.jpg', 0),
(3, 'Pommes rouges',              'Fruits',        'Pommes croquantes et sucrées.', 4.50, 'kg', 0, 'pommes.jpg', 0),
(1, 'Poires',                     'Fruits',        'Poires fondantes de saison.', 5.20, 'kg', 35, 'poires.jpg', 0);

INSERT INTO commande (reference, nomClient, emailClient, telephoneClient, adresseLivraison, ville, modePaiement, sousTotal, fraisLivraison, total, statutCommande, dateCommande) VALUES
('TQ-1001', 'Mariem Jlassi', 'mariem@mail.tn', '20 123 456', '12 rue de Marseille', 'Tunis',  'Paiement à la livraison', 74.00, 7.00, 81.00, 'Livrée',     DATE_SUB(NOW(), INTERVAL 9 DAY)),
('TQ-1002', 'Karim Saidi',   'karim@mail.tn',  '50 987 654', '4 avenue Habib Bourguiba', 'Sousse', 'D17 / e-Dinar', 105.00, 0.00, 105.00, 'Expédiée', DATE_SUB(NOW(), INTERVAL 3 DAY)),
('TQ-1003', 'Ines Mansour',  'ines@mail.tn',   '97 222 333', '8 rue Ibn Khaldoun',  'Sfax',   'Paiement à la livraison', 23.40, 7.00, 30.40, 'En attente', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO vente (idCommande, idProduit, idVendeur, quantite, prixUnitaire, montant, statutVente, dateVente) VALUES
(1, 1,  1, 2, 28.00, 56.00, 'Livrée',     DATE_SUB(NOW(), INTERVAL 9 DAY)),
(1, 7,  2, 1,  6.00,  6.00, 'Livrée',     DATE_SUB(NOW(), INTERVAL 9 DAY)),
(1, 14, 3, 1, 12.00, 12.00, 'Livrée',     DATE_SUB(NOW(), INTERVAL 9 DAY)),
(2, 11, 3, 3, 35.00,105.00, 'Confirmée',  DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, 5,  2, 5,  2.80, 14.00, 'En attente', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 9,  2, 4,  1.60,  6.40, 'En attente', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 10, 2, 1,  3.00,  3.00, 'En attente', DATE_SUB(NOW(), INTERVAL 1 DAY));


-- #########################################################
-- Pratiques durables (agriculture_durable)
-- (copie de agriculture_durable/database/agriculture_durable.sql)
-- #########################################################
-- ============================================================
--  TERRAQ - Module « Pratiques durables »
--  Base de données : agriculture_durable
--  Entités liées : exploitation (1) ---- (N) pratique
-- ============================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS agriculture_durable
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agriculture_durable;

DROP TABLE IF EXISTS pratique;
DROP TABLE IF EXISTS utilisateur;
DROP TABLE IF EXISTS exploitation;

CREATE TABLE exploitation (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom           VARCHAR(100)  NOT NULL UNIQUE,
  localisation  VARCHAR(120)  NOT NULL,
  superficie    DECIMAL(10,2) NOT NULL CHECK (superficie > 0),   -- en hectares
  type_culture  VARCHAR(80)   NULL,
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pratique (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre            VARCHAR(150) NOT NULL,
  categorie        ENUM('Eau','Sol','Biodiversité','Énergie') NOT NULL,
  statut           ENUM('Planifiée','En cours','Réalisée') NOT NULL DEFAULT 'Planifiée',
  date_application DATE NULL,
  description      TEXT NULL,
  exploitation_id  INT UNSIGNED NOT NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pratique_exploitation
    FOREIGN KEY (exploitation_id) REFERENCES exploitation(id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_pratique_statut (statut),
  INDEX idx_pratique_categorie (categorie)
) ENGINE=InnoDB;

INSERT INTO exploitation (nom, localisation, superficie, type_culture) VALUES
 ('Ferme Les Oliviers',      'Ariana',  42.50, 'Oliveraie'),
 ('Domaine du Soleil',       'Nabeul',  18.00, 'Maraîchage'),
 ('Exploitation Bio du Sud', 'Gabès',   65.75, 'Céréales');

INSERT INTO pratique (titre, categorie, statut, date_application, description, exploitation_id) VALUES
 ('Paillage du sol',            'Sol',          'Réalisée',  '2026-10-12', 'Couverture du sol avec de la paille pour limiter l''évaporation.', 1),
 ('Irrigation goutte-à-goutte', 'Eau',          'Réalisée',  '2026-09-28', 'Remplacement de l''aspersion par un réseau goutte-à-goutte.', 2),
 ('Rotation des cultures',      'Sol',          'En cours',  '2026-11-03', 'Alternance blé / maïs / légumineuses sur les parcelles A et B.', 1),
 ('Compostage des résidus',     'Sol',          'Planifiée', '2026-12-05', 'Valorisation des résidus de culture en compost.', 2),
 ('Plantation de haies',        'Biodiversité', 'Planifiée', '2026-12-10', 'Haies champêtres pour abriter les auxiliaires de culture.', 3),
 ('Réduction des pesticides',   'Biodiversité', 'Planifiée', '2027-01-15', 'Passage progressif vers la lutte biologique.', 3),
 ('Pompe solaire d''irrigation','Énergie',      'Planifiée', '2027-01-20', 'Installation d''une pompe solaire pour le forage.', 1);

-- Intégration : plus de table « utilisateur » dans ce module.
-- Les comptes et les rôles viennent du module Utilisateurs (base terraq_utilisateurs).


-- #########################################################
-- Gestion des exploitations (gestion_agricole)
-- (copie de gestion_agricole/database/gestion_agricole.sql)
-- #########################################################
-- ============================================================
-- GESTION AGRICOLE - SCHEMA COMPLET (MariaDB 10.4+ / MySQL 8+)
-- IMPORTANT : ce script supprime les anciennes tables de ce projet
-- (y compris l'ancienne table "parcelles" au pluriel) puis les recrée.
-- Exportez vos données avant import si vous souhaitez les conserver.
-- ============================================================

CREATE DATABASE IF NOT EXISTS gestion_agricole
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE gestion_agricole;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS parcelles;       -- ancien nom de table (version initiale)
DROP TABLE IF EXISTS parcelle;
DROP TABLE IF EXISTS exploitation;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'agriculteur') NOT NULL DEFAULT 'agriculteur',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exploitation (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    nom VARCHAR(150) NOT NULL,
    localisation VARCHAR(200) NOT NULL,
    surface_totale DECIMAL(12,2) NOT NULL,
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_exploitation_user (user_id),
    CONSTRAINT fk_exploitation_user
      FOREIGN KEY (user_id) REFERENCES users(id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_exploitation_surface CHECK (surface_totale > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE parcelle (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    exploitation_id INT UNSIGNED NOT NULL,
    nom VARCHAR(150) NOT NULL,
    culture VARCHAR(100) NOT NULL,
    surface DECIMAL(12,2) NOT NULL,
    perimetre DECIMAL(12,2) NOT NULL,
    type_sol VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_parcelle_exploitation (exploitation_id),
    KEY idx_parcelle_culture (culture),
    KEY idx_parcelle_sol (type_sol),
    CONSTRAINT fk_parcelle_exploitation
      FOREIGN KEY (exploitation_id) REFERENCES exploitation(id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_parcelle_surface CHECK (surface > 0),
    CONSTRAINT chk_parcelle_perimetre CHECK (perimetre > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Aucune donnée utilisateur ni aucun mot de passe par défaut n'est créé.
-- Créez le premier administrateur avec /setup.php après l'import.


-- #########################################################
-- Registre des récoltes (registre_recoltes)
-- (copie de registre_recoltes/database/terraq_recoltes.sql)
-- #########################################################
-- =========================================================
-- TERRAQ · Module Registre des récoltes
-- Base terraq_recoltes : Catégorie (1) → Récolte (N)
-- Les comptes viennent du module Utilisateurs (base terraq_utilisateurs) :
-- utilisateur_id = idUtilisateur du compte (Ahmed = 3, Salma = 4 dans les données de démonstration).
-- =========================================================
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS terraq_recoltes;
CREATE DATABASE terraq_recoltes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terraq_recoltes;

CREATE TABLE categorie_recolte (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id  INT UNSIGNED NOT NULL,              -- propriétaire du registre
    nom             VARCHAR(60)  NOT NULL,
    UNIQUE KEY uq_categorie (utilisateur_id, nom)        -- règle métier : pas deux fois le même nom
) ENGINE=InnoDB;

CREATE TABLE recolte (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id  INT UNSIGNED NOT NULL,
    categorie_id    INT UNSIGNED NOT NULL,              -- clé étrangère vers la catégorie (jointure)
    culture         VARCHAR(100) NOT NULL,
    parcelle        VARCHAR(100) NOT NULL,
    date_recolte    DATE NOT NULL,
    poids           DECIMAL(10,2) NOT NULL CHECK (poids > 0),
    notes           VARCHAR(1000) NOT NULL DEFAULT '',
    CONSTRAINT fk_recolte_categorie FOREIGN KEY (categorie_id) REFERENCES categorie_recolte(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Données de démonstration : registres d'Ahmed (3) et de Salma (4)
INSERT INTO categorie_recolte (id, utilisateur_id, nom) VALUES
(1, 3, 'Olives'), (2, 3, 'Céréales'), (3, 4, 'Légumes'), (4, 4, 'Fruits');

INSERT INTO recolte (utilisateur_id, categorie_id, culture, parcelle, date_recolte, poids, notes) VALUES
(3, 1, 'Olives Chemlali', 'Oliveraie sud',  DATE_SUB(CURDATE(), INTERVAL 12 DAY), 820.50, 'Bonne maturité, cueillette manuelle.'),
(3, 1, 'Olives Chétoui',  'Oliveraie nord', DATE_SUB(CURDATE(), INTERVAL 5 DAY),  410.00, ''),
(3, 2, 'Blé dur',         'Champ nord',     DATE_SUB(CURDATE(), INTERVAL 160 DAY), 2350.00, 'Rendement correct malgré la sécheresse.'),
(4, 3, 'Tomates',         'Serre 1',        DATE_SUB(CURDATE(), INTERVAL 3 DAY),  145.75, 'Variété cerise bio.'),
(4, 3, 'Piments',         'Serre 2',        DATE_SUB(CURDATE(), INTERVAL 8 DAY),  62.20, ''),
(4, 4, 'Fraises',         'Parcelle est',   DATE_SUB(CURDATE(), INTERVAL 20 DAY), 38.40, 'Première récolte de la saison.');


-- #########################################################
-- Location de matériel (location_materiel)
-- (copie de location_materiel/database/terraq_location.sql)
-- #########################################################
-- =========================================================
-- TERRAQ · Module Location de matériel
-- Base terraq_location : Matériel (1) → Location (N)
-- Les comptes viennent du module Utilisateurs (idUtilisateur = compte TERRAQ).
-- =========================================================
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS terraq_location;
CREATE DATABASE terraq_location CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terraq_location;

CREATE TABLE materiel (
    idMateriel      INT AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(100) NOT NULL UNIQUE,
    categorie       ENUM('Tracteur','Drone','Irrigation','Récolte','Outil') NOT NULL,
    description     VARCHAR(500) NOT NULL DEFAULT '',
    prixJour        DECIMAL(8,2) NOT NULL CHECK (prixJour > 0),       -- prix de location par jour (DT)
    quantiteTotale  INT NOT NULL CHECK (quantiteTotale >= 1),           -- nombre d'exemplaires
    disponible      TINYINT(1) NOT NULL DEFAULT 1,                      -- visible à la location ou non
    dateAjout       DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE location (
    idLocation      INT AUTO_INCREMENT PRIMARY KEY,
    idMateriel      INT NOT NULL,                                       -- clé étrangère (jointure)
    idUtilisateur   INT NOT NULL,                                       -- compte du module Utilisateurs
    nomClient       VARCHAR(100) NOT NULL,
    quantite        INT NOT NULL CHECK (quantite > 0),
    dateDebut       DATE NOT NULL,
    dateFin         DATE NOT NULL,
    montant         DECIMAL(10,2) NOT NULL,                             -- calculé par le contrôleur
    statut          ENUM('En attente','Confirmée','Annulée') NOT NULL DEFAULT 'En attente',
    dateCreation    DATETIME DEFAULT CURRENT_TIMESTAMP,
    CHECK (dateFin >= dateDebut),
    CONSTRAINT fk_location_materiel FOREIGN KEY (idMateriel) REFERENCES materiel(idMateriel) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO materiel (nom, categorie, description, prixJour, quantiteTotale) VALUES
('Tracteur John Deere 5075E', 'Tracteur',   'Tracteur 75 ch, idéal pour le labour et le transport.', 180.00, 2),
('Tracteur Massey Ferguson',  'Tracteur',   'Tracteur polyvalent 65 ch avec relevage avant.',        150.00, 1),
('Drone DJI Agras T40',       'Drone',      'Drone de pulvérisation, 40 L, cartographie des parcelles.', 250.00, 1),
('Kit goutte-à-goutte 1 ha',  'Irrigation', 'Kit complet : tuyaux, goutteurs, filtre et vannes.',     35.00, 5),
('Moissonneuse compacte',     'Récolte',    'Moissonneuse-batteuse pour petites parcelles de céréales.', 400.00, 1),
('Motoculteur',               'Outil',      'Motoculteur 7 ch pour le jardin et le maraîchage.',     40.00, 3);

-- Ahmed (3) et Salma (4) sont des agriculteurs, Mariem (7) une cliente (comptes du module Utilisateurs)
INSERT INTO location (idMateriel, idUtilisateur, nomClient, quantite, dateDebut, dateFin, montant, statut) VALUES
(1, 3, 'Ahmed Ben Ali',  1, DATE_SUB(CURDATE(), INTERVAL 2 DAY),  DATE_ADD(CURDATE(), INTERVAL 3 DAY),  1080.00, 'Confirmée'),
(3, 4, 'Salma Trabelsi', 1, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  DATE_ADD(CURDATE(), INTERVAL 6 DAY),  500.00,  'En attente'),
(4, 4, 'Salma Trabelsi', 2, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 20 DAY), 693.00,  'Confirmée'),
(6, 7, 'Mariem Jlassi',  1, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  DATE_ADD(CURDATE(), INTERVAL 2 DAY),  80.00,   'En attente');


-- #########################################################
-- Blog : tables
-- (copie de blog (article-type)/database/schema.sql)
-- #########################################################
-- TERRAQ | Base MySQL 8 / MariaDB 10.4+ (phpMyAdmin / XAMPP)
-- Importer ce fichier depuis phpMyAdmin (onglet Importer).
CREATE DATABASE IF NOT EXISTS `terraq` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `terraq`;

CREATE TABLE IF NOT EXISTS utilisateurs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  identite VARCHAR(300) NOT NULL UNIQUE,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(254) NOT NULL,
  mot_de_passe VARCHAR(255) DEFAULT NULL,
  fournisseur ENUM('local','google','microsoft') NOT NULL,
  role ENUM('agriculteur','conseiller','administrateur') NOT NULL DEFAULT 'agriculteur',
  actif TINYINT(1) NOT NULL DEFAULT 1,
  version_session INT UNSIGNED NOT NULL DEFAULT 0,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  doit_changer_mdp TINYINT(1) NOT NULL DEFAULT 0,
  derniere_connexion DATETIME DEFAULT NULL,
  INDEX idx_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profils (
  utilisateur_id INT UNSIGNED NOT NULL PRIMARY KEY,
  telephone VARCHAR(80) NOT NULL DEFAULT '',
  region VARCHAR(100) NOT NULL DEFAULT '',
  langue VARCHAR(50) NOT NULL DEFAULT 'Français',
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS exploitations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT UNSIGNED NOT NULL,
  nom VARCHAR(100) NOT NULL,
  localisation VARCHAR(120) NOT NULL,
  superficie DOUBLE NOT NULL,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS parcelles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exploitation_id INT UNSIGNED NOT NULL,
  nom VARCHAR(100) NOT NULL,
  superficie DOUBLE NOT NULL,
  sol VARCHAR(80) NOT NULL,
  culture VARCHAR(80) NOT NULL DEFAULT '',
  FOREIGN KEY (exploitation_id) REFERENCES exploitations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS consommation (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parcelle_id INT UNSIGNED NOT NULL,
  date_releve VARCHAR(10) NOT NULL,
  volume DOUBLE NOT NULL,
  methode VARCHAR(80) NOT NULL,
  FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS irrigation (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parcelle_id INT UNSIGNED NOT NULL,
  date_prevue VARCHAR(10) NOT NULL,
  objectif DOUBLE NOT NULL,
  FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS guides (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(120) NOT NULL,
  categorie VARCHAR(80) NOT NULL,
  contenu TEXT NOT NULL,
  publie TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS actions_durables (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exploitation_id INT UNSIGNED NOT NULL,
  titre VARCHAR(100) NOT NULL,
  categorie VARCHAR(80) NOT NULL,
  date_action VARCHAR(10) NOT NULL,
  FOREIGN KEY (exploitation_id) REFERENCES exploitations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS demandes_ia (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT UNSIGNED NOT NULL,
  parcelle_id INT UNSIGNED DEFAULT NULL,
  question TEXT NOT NULL,
  conseil TEXT NOT NULL,
  source VARCHAR(80) NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
  FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tentatives_connexion (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cle VARCHAR(254) NOT NULL,
  cree_le BIGINT NOT NULL,
  INDEX idx_tentatives_cle (cle, cree_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS journal_securite (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT UNSIGNED DEFAULT NULL,
  acteur VARCHAR(254) NOT NULL DEFAULT '',
  action VARCHAR(60) NOT NULL,
  details VARCHAR(400) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Un jeton est enregistré sous forme d'empreinte SHA-256 ; utilisation unique, durée 30 minutes.
CREATE TABLE IF NOT EXISTS recuperations_mdp (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT UNSIGNED NOT NULL,
  empreinte CHAR(64) NOT NULL UNIQUE,
  expire_le BIGINT NOT NULL,
  cree_le BIGINT NOT NULL,
  INDEX idx_recuperations_expire (expire_le),
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Blog : types d'articles + articles
-- Extension Blog TERRAQ (importer après database/schema.sql)

CREATE TABLE IF NOT EXISTS types_articles (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nom VARCHAR(80) NOT NULL UNIQUE,
 description VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS articles (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 utilisateur_id INT UNSIGNED NULL,
 type_id INT UNSIGNED NOT NULL,
 titre VARCHAR(160) NOT NULL,
 contenu TEXT NOT NULL,
 image_url VARCHAR(255) DEFAULT NULL,
 video_url VARCHAR(255) DEFAULT NULL,
 publie TINYINT(1) NOT NULL DEFAULT 0,
 cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_articles_type (type_id),
 INDEX idx_articles_auteur (utilisateur_id),
 CONSTRAINT fk_blog_article_type FOREIGN KEY(type_id) REFERENCES types_articles(id) ON DELETE RESTRICT,
 CONSTRAINT fk_blog_article_auteur FOREIGN KEY(utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO types_articles (nom,description) VALUES
 ('Conseils agricoles','Bonnes pratiques agricoles'),
 ('Innovation','Technologies et agriculture intelligente'),
 ('Environnement','Durabilité et préservation des ressources');


-- TERRAQ : 5 articles d'exemple (importer après les tables Blog)
-- Les articles sont publiés par « Équipe TERRAQ » (auteur sans utilisateur associé).
USE terraq;
INSERT INTO articles (utilisateur_id,type_id,titre,contenu,publie)
SELECT NULL,t.id,'Économiser l’eau avec l’irrigation goutte à goutte',
'L’irrigation goutte à goutte permet de diriger l’eau vers les racines des plantes et de limiter les pertes par évaporation. Pour commencer, vérifiez les besoins de chaque culture, inspectez régulièrement les tuyaux et surveillez l’humidité du sol. Un suivi simple aide à mieux planifier les apports en eau.',1
FROM types_articles t WHERE t.nom='Conseils agricoles'
AND NOT EXISTS(SELECT 1 FROM articles a WHERE a.titre='Économiser l’eau avec l’irrigation goutte à goutte');
INSERT INTO articles (utilisateur_id,type_id,titre,contenu,publie)
SELECT NULL,t.id,'Utiliser les capteurs pour suivre l’humidité du sol',
'Les capteurs d’humidité fournissent des indications utiles sur l’état du sol. Ils peuvent aider à décider du moment où arroser, mais leurs valeurs doivent être interprétées en fonction du terrain et des cultures. Pensez à comparer les mesures avec une observation directe et à entretenir vos équipements.',1
FROM types_articles t WHERE t.nom='Innovation'
AND NOT EXISTS(SELECT 1 FROM articles a WHERE a.titre='Utiliser les capteurs pour suivre l’humidité du sol');
INSERT INTO articles (utilisateur_id,type_id,titre,contenu,publie)
SELECT NULL,t.id,'Le compost pour améliorer la qualité de la terre',
'Le compostage valorise les résidus végétaux et peut améliorer la structure du sol. Variez les matières sèches et humides, aérez le mélange et évitez les déchets inadaptés. Une matière bien décomposée peut contribuer à la fertilité et à la vie biologique de votre parcelle.',1
FROM types_articles t WHERE t.nom='Environnement'
AND NOT EXISTS(SELECT 1 FROM articles a WHERE a.titre='Le compost pour améliorer la qualité de la terre');
INSERT INTO articles (utilisateur_id,type_id,titre,contenu,publie)
SELECT NULL,t.id,'Planifier la rotation des cultures',
'Alterner les familles de cultures d’une saison à l’autre permet de diversifier les besoins du sol et de limiter certains problèmes sanitaires. Notez les cultures de chaque parcelle et les résultats observés. Adaptez toujours votre rotation aux conditions locales et aux besoins de votre exploitation.',1
FROM types_articles t WHERE t.nom='Conseils agricoles'
AND NOT EXISTS(SELECT 1 FROM articles a WHERE a.titre='Planifier la rotation des cultures');
INSERT INTO articles (utilisateur_id,type_id,titre,contenu,publie)
SELECT NULL,t.id,'Comment les outils numériques accompagnent les agriculteurs',
'Une application de suivi agricole peut regrouper les parcelles, les observations et les consommations d’eau. Les données deviennent plus utiles lorsqu’elles sont régulières, compréhensibles et protégées. Choisissez des outils simples et vérifiez les informations avant de prendre une décision importante.',1
FROM types_articles t WHERE t.nom='Innovation'
AND NOT EXISTS(SELECT 1 FROM articles a WHERE a.titre='Comment les outils numériques accompagnent les agriculteurs');

-- TERRAQ Blog : likes et commentaires
-- Importer UNE FOIS sur une base existante (sans perdre les articles).
USE terraq;
CREATE TABLE IF NOT EXISTS likes_articles (
  article_id INT UNSIGNED NOT NULL,
  utilisateur_id INT UNSIGNED NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (article_id, utilisateur_id),
  INDEX idx_like_utilisateur (utilisateur_id),
  CONSTRAINT fk_like_article FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  CONSTRAINT fk_like_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commentaires_articles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  article_id INT UNSIGNED NOT NULL,
  utilisateur_id INT UNSIGNED NOT NULL,
  contenu VARCHAR(1000) NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_comment_article_date (article_id,cree_le),
  CONSTRAINT fk_comment_article FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  CONSTRAINT fk_comment_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- #########################################################
-- Blog : 5 articles d'exemple
-- (copie de blog (article-type)/database/blog-exemples.sql)
-- #########################################################
-- TERRAQ : 5 articles d'exemple (importer après les tables Blog)
-- Les articles sont publiés par « Équipe TERRAQ » (auteur sans utilisateur associé).
USE terraq;
INSERT INTO articles (utilisateur_id,type_id,titre,contenu,publie)
SELECT NULL,t.id,'Économiser l’eau avec l’irrigation goutte à goutte',
'L’irrigation goutte à goutte permet de diriger l’eau vers les racines des plantes et de limiter les pertes par évaporation. Pour commencer, vérifiez les besoins de chaque culture, inspectez régulièrement les tuyaux et surveillez l’humidité du sol. Un suivi simple aide à mieux planifier les apports en eau.',1
FROM types_articles t WHERE t.nom='Conseils agricoles'
AND NOT EXISTS(SELECT 1 FROM articles a WHERE a.titre='Économiser l’eau avec l’irrigation goutte à goutte');
INSERT INTO articles (utilisateur_id,type_id,titre,contenu,publie)
SELECT NULL,t.id,'Utiliser les capteurs pour suivre l’humidité du sol',
'Les capteurs d’humidité fournissent des indications utiles sur l’état du sol. Ils peuvent aider à décider du moment où arroser, mais leurs valeurs doivent être interprétées en fonction du terrain et des cultures. Pensez à comparer les mesures avec une observation directe et à entretenir vos équipements.',1
FROM types_articles t WHERE t.nom='Innovation'
AND NOT EXISTS(SELECT 1 FROM articles a WHERE a.titre='Utiliser les capteurs pour suivre l’humidité du sol');
INSERT INTO articles (utilisateur_id,type_id,titre,contenu,publie)
SELECT NULL,t.id,'Le compost pour améliorer la qualité de la terre',
'Le compostage valorise les résidus végétaux et peut améliorer la structure du sol. Variez les matières sèches et humides, aérez le mélange et évitez les déchets inadaptés. Une matière bien décomposée peut contribuer à la fertilité et à la vie biologique de votre parcelle.',1
FROM types_articles t WHERE t.nom='Environnement'
AND NOT EXISTS(SELECT 1 FROM articles a WHERE a.titre='Le compost pour améliorer la qualité de la terre');
INSERT INTO articles (utilisateur_id,type_id,titre,contenu,publie)
SELECT NULL,t.id,'Planifier la rotation des cultures',
'Alterner les familles de cultures d’une saison à l’autre permet de diversifier les besoins du sol et de limiter certains problèmes sanitaires. Notez les cultures de chaque parcelle et les résultats observés. Adaptez toujours votre rotation aux conditions locales et aux besoins de votre exploitation.',1
FROM types_articles t WHERE t.nom='Conseils agricoles'
AND NOT EXISTS(SELECT 1 FROM articles a WHERE a.titre='Planifier la rotation des cultures');
INSERT INTO articles (utilisateur_id,type_id,titre,contenu,publie)
SELECT NULL,t.id,'Comment les outils numériques accompagnent les agriculteurs',
'Une application de suivi agricole peut regrouper les parcelles, les observations et les consommations d’eau. Les données deviennent plus utiles lorsqu’elles sont régulières, compréhensibles et protégées. Choisissez des outils simples et vérifiez les informations avant de prendre une décision importante.',1
FROM types_articles t WHERE t.nom='Innovation'
AND NOT EXISTS(SELECT 1 FROM articles a WHERE a.titre='Comment les outils numériques accompagnent les agriculteurs');

