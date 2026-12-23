# TERRAQ – Module « Location de matériel »

Les agriculteurs et les clients louent du **matériel agricole** (tracteurs, drones, irrigation, récolte, outils) pour une période donnée. L'administrateur gère le matériel et les locations.

## Architecture MVC

| Couche | FrontOffice | BackOffice |
|--------|-------------|------------|
| **Modèle** | `models/location/` : `Materiel.php`, `Location.php` | réutilise `models/location/` |
| **Vue** | `views/FrontOffice/location/` : `catalogue`, `louer`, `mes-locations`, `layout`, `includes/`, `assets/` (CSS et JS communs) | `views/BackOffice/location/` : `dashboard`, `materiels`, `materiel`, `locations`, `location`, `layout`, `includes/sidebar` |
| **Contrôleur** | `controllers/FrontOffice/location/` : `MaterielController.php`, `LocationController.php` (PDO, validation, règles métier) | `controllers/BackOffice/location/` : `DashboardLocationController.php`, `MaterielAdminController.php`, `LocationAdminController.php` (réutilisent ceux du FrontOffice) |

- Points d'entrée (routeurs `?page=`) : `views/FrontOffice/location/index.php` et `views/BackOffice/location/index.php` · configuration : `config/location.php`
- Les anciennes adresses `index.php` et `admin.php` (racine du module) redirigent vers ces deux routeurs.
- **Entités liées par jointure** : **Matériel** (1) → **Location** (N), clé étrangère `location.idMateriel` → `materiel.idMateriel`
- Base de données : `terraq_location` (script `database/location.sql`)
- **Auteur** : Amen Lachiheb (pseudo GitHub : à compléter) — dans l'historique, le module est ajouté par `f92083f` (fichiers envoyés par les membres) puis reconstruit en MVC dans `d3a22fb`.

## Les deux entités (jointure)

| Matériel (`materiel`) | Location (`location`) |
|---|---|
| idMateriel, nom (unique), categorie, description, prixJour, quantiteTotale, disponible | idLocation, **idMateriel (clé étrangère)**, idUtilisateur, nomClient, quantite, dateDebut, dateFin, montant, statut |

- Relation **1 matériel → N locations** (`ON DELETE RESTRICT`).
- Jointures : `INNER JOIN` pour afficher chaque location avec son matériel ; `LEFT JOIN + GROUP BY` pour les exemplaires loués aujourd'hui et le nombre de locations de chaque matériel.

## Fonctionnalités

| Espace | Qui ? | Ce qu'on peut faire |
|---|---|---|
| **FrontOffice** `views/FrontOffice/location/index.php` | tout le monde | catalogue avec recherche, filtre par catégorie, exemplaires libres aujourd'hui |
| | **Agriculteur, Client** (connecté) | louer (création), **mes locations** : modifier ou annuler avant le début |
| **BackOffice** `views/BackOffice/location/index.php` | **Administrateur** | tableau de bord, **CRUD du matériel**, **CRUD des locations**, changement de statut |

Les comptes et les rôles viennent du **module Utilisateurs** (connexion commune à tout TERRAQ).

## Règles métier

- **Simples** : nom du matériel unique (3 à 100 caractères) ; prix par jour > 0 ; 1 à 100 exemplaires ; quantité louée ≥ 1 ; la location ne commence pas dans le passé ; la fin est après le début ; 60 jours au maximum ; un membre ne modifie/annule que **ses** locations et seulement **avant leur début** ; on ne supprime pas un matériel qui a des locations (on le rend indisponible).
- **Avancées** (fonctionnalité propre au module) :
  1. **Disponibilité sur la période** : avant d'accepter une location, on calcule jour par jour le nombre d'exemplaires déjà réservés (périodes qui se chevauchent, hors locations annulées). Si la quantité demandée dépasse les exemplaires libres, la location est refusée (« Seulement 1 exemplaire libre sur cette période »). On ne peut pas non plus baisser le stock sous les réservations futures.
  2. **Montant calculé automatiquement** : jours × prix par jour × quantité, avec **10 % de remise dès 7 jours** (calcul affiché en direct en JavaScript et refait en PHP).
  3. **Période automatique** : à venir / en cours / terminée selon la date du jour.

## Contrôle de saisie

- **JavaScript** : `assets/location/js/validation.js` (règles `data-rules` : required, min, max, entier, prix, date, notpast, after).
- **PHP** : `valider()` dans `controllers/FrontOffice/location/MaterielController.php` et `controllers/FrontOffice/location/LocationController.php`.

## Sécurité

Connexion commune (session TERRAQ), rôle vérifié à chaque page, jeton **CSRF** sur chaque formulaire POST, requêtes préparées **PDO**, échappement `htmlspecialchars` (`e()`).

## Arborescence

```
models/location/                        ← modèles du module (M)
controllers/FrontOffice/location/       ← contrôleurs du site (C)
controllers/BackOffice/location/        ← contrôleurs de l'administration (C)
views/FrontOffice/location/    ← pages du site (V), entrée : index.php
views/BackOffice/location/     ← pages d'administration (V), entrée : index.php
assets/location/                ← css, js, images
config/location.php             ← réglages du module (base : terraq_location)
```

## Lancer le module

1. Importer `database/location.sql`.
2. Ouvrir le module depuis le portail. Pour louer : `salma@terraq.tn` ou `mariem@mail.tn` ; BackOffice : `admin@terraq.tn` (mot de passe `Terraq@2026`).
