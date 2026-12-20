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
