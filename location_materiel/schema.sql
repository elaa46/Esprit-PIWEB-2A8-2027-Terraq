CREATE DATABASE IF NOT EXISTS terraq CHARACTER SET utf8mb4;
USE terraq;

CREATE TABLE produit (
  id    INT AUTO_INCREMENT PRIMARY KEY,
  nom   VARCHAR(120) NOT NULL,
  photo VARCHAR(255) NOT NULL
);

CREATE TABLE location (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  produit_id INT NOT NULL,
  quantite   INT NOT NULL CHECK (quantite > 0),
  date_debut DATE NOT NULL,
  date_fin   DATE NOT NULL,
  CHECK (date_fin >= date_debut),
  FOREIGN KEY (produit_id) REFERENCES produit(id) ON DELETE CASCADE
);

INSERT INTO produit (nom, photo) VALUES
 ('Tracteur John Deere 5075E', 'img/tracteur1.jpg'),
 ('Drone DJI Agras T40',       'img/drone1.jpg'),
 ('Tracteur Massey Ferguson',  'img/tracteur2.jpg');

INSERT INTO location (produit_id, quantite, date_debut, date_fin) VALUES
 (1, 2, CURDATE() - INTERVAL 5 DAY,  CURDATE() + INTERVAL 10 DAY),
 (2, 1, CURDATE() + INTERVAL 3 DAY,  CURDATE() + INTERVAL 14 DAY),
 (3, 1, CURDATE() - INTERVAL 30 DAY, CURDATE() - INTERVAL 20 DAY);

CREATE VIEW v_locations AS
SELECT l.id, p.nom, p.photo, l.quantite, l.date_debut, l.date_fin,
  DATEDIFF(l.date_fin, l.date_debut) + 1 AS jours,
  CASE WHEN CURDATE() < l.date_debut THEN 'à venir'
       WHEN CURDATE() > l.date_fin   THEN 'terminée'
       ELSE 'en cours' END AS statut
FROM location l JOIN produit p ON p.id = l.produit_id;
