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
