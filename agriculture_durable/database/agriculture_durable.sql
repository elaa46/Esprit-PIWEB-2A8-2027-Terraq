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

-- ------------------------------------------------------------
--  Utilisateurs (connexion)  -  mots de passe hachés (bcrypt)
--  admin@terraq.tn / Admin@123   |   user@terraq.tn / User@1234
-- ------------------------------------------------------------
CREATE TABLE utilisateur (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom           VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe  VARCHAR(255) NOT NULL,
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES
 ('Administrateur', 'admin@terraq.tn', '$2y$10$77L8APIbop8qdaWgaMkdRuwxPQlMLST8hqrfvYvA042xEEnSJr1c.', 'admin'),
 ('Agriculteur',    'user@terraq.tn',  '$2y$10$uwm20LSsw8f.43FE3nqeyuD8ib/wEaDEqCO/tC/TeA2HRnr2bGCOu', 'user');
