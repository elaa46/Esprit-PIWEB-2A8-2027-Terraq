-- TERRAQ : nouvelles tables Blog (installation neuve)
USE terraq;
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
