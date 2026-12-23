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
