-- ============================================================
--  TERRAQ - Module « Pratiques durables »
--  Base de données : agriculture_durable
--  Entités liées : exploitation (1) ---- (N) pratique
--
--  Ce script n'efface RIEN : il crée ce qui manque et met à jour une ancienne base.
--  Les comptes viennent du module Utilisateurs (base terraq_utilisateurs) :
--  exploitation.email_agriculteur = e-mail du compte TERRAQ responsable.
-- ============================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS agriculture_durable
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agriculture_durable;

CREATE TABLE IF NOT EXISTS exploitation (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom               VARCHAR(100)  NOT NULL UNIQUE,
  localisation      VARCHAR(120)  NOT NULL,
  superficie        DECIMAL(10,2) NOT NULL CHECK (superficie > 0),   -- en hectares
  type_culture      VARCHAR(80)   NULL,
  email_agriculteur VARCHAR(120)  NULL,                              -- compte TERRAQ responsable
  created_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Mise à jour d'une ancienne base : ajoute la colonne seulement si elle manque
ALTER TABLE exploitation ADD COLUMN IF NOT EXISTS email_agriculteur VARCHAR(120) NULL AFTER type_culture;
ALTER TABLE exploitation ADD INDEX IF NOT EXISTS idx_exploitation_agriculteur (email_agriculteur);

CREATE TABLE IF NOT EXISTS pratique (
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

-- Données de démonstration : ajoutées seulement si la table est vide
INSERT INTO exploitation (nom, localisation, superficie, type_culture)
SELECT d.* FROM (
 SELECT 'Ferme Les Oliviers' AS nom, 'Ariana' AS localisation, 42.50 AS superficie, 'Oliveraie' AS type_culture
 UNION ALL SELECT 'Domaine du Soleil', 'Nabeul', 18.00, 'Maraîchage'
 UNION ALL SELECT 'Exploitation Bio du Sud', 'Gabès', 65.75, 'Céréales'
) d
WHERE NOT EXISTS (SELECT 1 FROM exploitation);

INSERT INTO pratique (titre, categorie, statut, date_application, description, exploitation_id)
SELECT s.titre, s.categorie, s.statut, s.date_application, s.description, e.id
FROM (
 SELECT 'Paillage du sol' AS titre, 'Sol' AS categorie, 'Réalisée' AS statut, '2026-10-12' AS date_application, 'Couverture du sol avec de la paille.' AS description, 'Ferme Les Oliviers' AS ferme
 UNION ALL SELECT 'Irrigation goutte-à-goutte', 'Eau', 'Réalisée', '2026-09-28', 'Remplacement de l''aspersion par un réseau goutte-à-goutte.', 'Domaine du Soleil'
 UNION ALL SELECT 'Rotation des cultures', 'Sol', 'En cours', '2026-11-03', 'Alternance des cultures sur les parcelles.', 'Ferme Les Oliviers'
 UNION ALL SELECT 'Compostage des résidus', 'Sol', 'Planifiée', '2026-12-05', 'Valorisation des résidus de culture en compost.', 'Domaine du Soleil'
 UNION ALL SELECT 'Plantation de haies', 'Biodiversité', 'Planifiée', '2026-12-10', 'Haies champêtres pour abriter les auxiliaires de culture.', 'Exploitation Bio du Sud'
 UNION ALL SELECT 'Réduction des pesticides', 'Biodiversité', 'Planifiée', '2027-01-15', 'Passage progressif vers la lutte biologique.', 'Exploitation Bio du Sud'
 UNION ALL SELECT 'Pompe solaire d''irrigation', 'Énergie', 'Planifiée', '2027-01-20', 'Installation d''une pompe solaire pour le forage.', 'Ferme Les Oliviers'
) s JOIN exploitation e ON e.nom = s.ferme
WHERE NOT EXISTS (SELECT 1 FROM pratique);

-- Attribue les exploitations de démonstration (seulement si elles n'ont pas encore de responsable)
UPDATE exploitation SET email_agriculteur = 'salma@terraq.tn'   WHERE nom = 'Ferme Les Oliviers'      AND email_agriculteur IS NULL;
UPDATE exploitation SET email_agriculteur = 'ahmed@terraq.tn'   WHERE nom = 'Domaine du Soleil'       AND email_agriculteur IS NULL;
UPDATE exploitation SET email_agriculteur = 'youssef@terraq.tn' WHERE nom = 'Exploitation Bio du Sud' AND email_agriculteur IS NULL;
