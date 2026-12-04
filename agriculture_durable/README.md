# TERRAQ – Module « Pratiques durables » (agriculture durable)

CRUD de 2 entités liées par une jointure : **exploitation (1) — (N) pratique**.
Architecture MVC · POO · PDO · Front Office + Back Office · connexion commune TERRAQ (module Utilisateurs) avec rôles.

## Installation (XAMPP)
1. Copier le dossier `agriculture_durable` dans `C:\xampp\htdocs\`.
2. Démarrer Apache + MySQL, puis importer `database/agriculture_durable.sql` (phpMyAdmin > Importer, ou onglet SQL).
3. Adapter si besoin `config/config.php` (DB_USER / DB_PASS).
4. Ouvrir :
   - Front Office : http://localhost/agriculture_durable/
   - Back Office  : http://localhost/agriculture_durable/admin.php

## Comptes et rôles (intégration TERRAQ)
- La connexion est **commune à tout TERRAQ** (module Utilisateurs) : ce module n'a plus sa propre table `utilisateur`.
- **FrontOffice** : rôles Agriculteur, Conseiller agricole, Administrateur. **BackOffice** (`admin.php`) : rôle **Administrateur** seulement (vérifié à chaque page par `Auth::requireArea()`).
- Comptes de démonstration (mot de passe `Terraq@2026`) : `salma@terraq.tn` (Agriculteur), `admin@terraq.tn` (Administrateur).

## Sécurité
- Jeton **CSRF** dans chaque formulaire POST (`Auth::csrfField()`), vérifié par le routeur avant toute écriture.
- Requêtes préparées PDO, échappement `e()`, session commune HttpOnly/SameSite avec expiration après 30 minutes.

## Structure
- `index.php` / `admin.php` : points d'entrée Front / Back
- `core/` : Router, Controller de base, Database (PDO singleton), helpers
- `models/` : ExploitationEntite, PratiqueEntite (POO : attributs privés + getters/setters) ; Exploitation, Pratique (requêtes PDO préparées, jointures, validation)
- `controllers/` : PratiqueController, ExploitationController, DashboardController
- `views/includes/` : parties communes (head, navbar, sidebar, flash, scripts) — atelier Intégration Template
- `views/` : layouts front/back + pages (pratiques, exploitations, dashboard)
- `public/assets/` : CSS (template TERRAQ) + `js/app.js` (AJAX + validation)
- `database/agriculture_durable.sql` : schéma + données de test

## Règles métiers
Simples : titre obligatoire · Planifiée ⇒ pas de date passée · Réalisée ⇒ date obligatoire et non future ·
exploitation obligatoire · nom d'exploitation unique · superficie > 0 · suppression d'une exploitation interdite si elle a des actions.
Avancées : score de durabilité par exploitation (réalisées ÷ total) · détection des actions planifiées en retard · stats par catégorie.
