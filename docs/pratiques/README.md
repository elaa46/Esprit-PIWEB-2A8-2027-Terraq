# TERRAQ : module Pratiques durables

Auteur : Mohamed Ali Selmi · branche `membre/mohamed-ali-selmi` · base `agriculture_durable`

Entités liées : **Exploitation (1) → Pratique (N)**, clé étrangère `pratique.exploitation_id`.

## Où est le code

| Partie | Fichiers |
|---|---|
| Modèles | `models/pratiques/ExploitationDurable.php`, `ExploitationDurableEntite.php`, `Pratique.php`, `PratiqueEntite.php`, `Recommandation.php` |
| Contrôleurs | `controllers/FrontOffice/pratiques/` : `AccueilPratiques`, `Pratique`, `ExploitationDurable`, `Recommandation`, `AuthPratiques` · `controllers/BackOffice/pratiques/DashboardPratiquesController.php` |
| Vues | `views/FrontOffice/pratiques/` (partagées) et `views/BackOffice/pratiques/` (remplacent celles du FrontOffice quand elles existent) |
| Réglages | `config/pratiques.php` et `config/pratiques/` (routeur, droits, contrôleur de base, Gemini) |

## Installation

1. Importer `database/pratiques.sql` dans phpMyAdmin. Le script n'efface rien : il crée la base ou met à jour l'ancienne.
2. Se connecter avec un compte TERRAQ, puis ouvrir le module depuis le portail.
3. Facultatif, pour l'analyse par IA : copier `config/pratiques/cle_gemini.exemple.php` sous le nom `cle_gemini.php` et y coller sa clé. Ce fichier est ignoré par Git.

## Droits

| Rôle | Accès |
|---|---|
| ADMIN | FrontOffice et BackOffice, toutes les exploitations |
| CONSEILLER | FrontOffice, toutes les exploitations |
| AGRICULTEUR | FrontOffice, seulement SES exploitations (`exploitation.email_agriculteur` = e-mail du compte) |

## Règles métier

- Une action planifiée n'a pas de date passée ; une action réalisée a une date, jamais future.
- Une exploitation qui possède des pratiques ne peut pas être supprimée.
- Un agriculteur ne lit et ne modifie que ses exploitations : la condition est ajoutée dans le SQL (`ExploitationDurable::scope()`).
- Recommandations, score sur 100 : **besoin** (note de 0 à 5 × 12 = 60 points) + **culture compatible** (25, ou 10 si la culture est inconnue) + **superficie** adaptée (15, sinon 5). Une culture incompatible ou une pratique déjà enregistrée est écartée. Les 5 meilleures sont affichées.
- Gemini n'intervient pas dans le score : il ajoute seulement une explication et une première étape.
