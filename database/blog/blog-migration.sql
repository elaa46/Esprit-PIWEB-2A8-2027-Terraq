-- À exécuter UNE SEULE FOIS sur une base TERRAQ où le Blog précédent existe déjà.
-- Sauvegarder votre base avant cette migration.
USE terraq;
ALTER TABLE articles
  ADD COLUMN utilisateur_id INT UNSIGNED NULL AFTER id,
  ADD COLUMN image_url VARCHAR(255) NULL AFTER contenu,
  ADD COLUMN video_url VARCHAR(255) NULL AFTER image_url,
  ADD INDEX idx_articles_auteur (utilisateur_id),
  ADD CONSTRAINT fk_blog_article_auteur FOREIGN KEY (utilisateur_id)
      REFERENCES utilisateurs(id) ON DELETE SET NULL;
-- Les anciens articles restent attribués à « Équipe TERRAQ ».
