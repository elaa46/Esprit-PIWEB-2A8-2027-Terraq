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
