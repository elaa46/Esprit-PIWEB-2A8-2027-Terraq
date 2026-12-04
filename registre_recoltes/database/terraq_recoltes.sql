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
