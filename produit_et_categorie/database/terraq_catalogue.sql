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
