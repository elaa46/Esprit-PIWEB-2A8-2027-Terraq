# TERRAQ – Module « Pratiques durables » (agriculture durable)

CRUD de 2 entités liées par une jointure : **exploitation (1) — (N) pratique**.
Architecture MVC · POO · PDO · Front Office + Back Office · connexion par email + mot de passe (sessions PHP, `password_hash`).

## Installation (XAMPP)
1. Copier le dossier `agriculture_durable` dans `C:\xampp\htdocs\`.
2. Démarrer Apache + MySQL, puis importer `database/agriculture_durable.sql` (phpMyAdmin > Importer, ou onglet SQL).
3. Adapter si besoin `config/config.php` (DB_USER / DB_PASS).
4. Ouvrir :
   - Front Office : http://localhost/agriculture_durable/
   - Back Office  : http://localhost/agriculture_durable/admin.php

## Comptes de test
- `admin@terraq.tn` / `Admin@123`
- `user@terraq.tn` / `User@1234`
Une seule page de connexion (email + mot de passe) : une fois connecté, on accède au Front Office **et** au Back Office.
Page de connexion : `index.php?c=auth&a=login` (ou `admin.php?c=auth&a=login`). Réimporter le SQL pour créer la table `utilisateur`.

## Structure
- `index.php` / `admin.php` : points d'entrée Front / Back
- `core/` : Router, Controller de base, Database (PDO singleton), helpers
- `models/` : Exploitation, Pratique (requêtes PDO préparées, jointures, validation)
- `controllers/` : PratiqueController, ExploitationController, DashboardController
- `views/` : layouts front/back + pages (pratiques, exploitations, dashboard)
- `public/assets/` : CSS (template TERRAQ) + `js/app.js` (AJAX + validation)
- `database/agriculture_durable.sql` : schéma + données de test

## Règles métiers
Simples : titre obligatoire · Planifiée ⇒ pas de date passée · Réalisée ⇒ date obligatoire et non future ·
exploitation obligatoire · nom d'exploitation unique · superficie > 0 · suppression d'une exploitation interdite si elle a des actions.
Avancées : score de durabilité par exploitation (réalisées ÷ total) · détection des actions planifiées en retard · stats par catégorie.
