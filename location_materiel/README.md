# TERRAQ – Module « Location de matériel »

Les agriculteurs et les clients louent du **matériel agricole** (tracteurs, drones, irrigation, récolte, outils) pour une période donnée. L'administrateur gère le matériel et les locations.

## Architecture MVC

| Couche | FrontOffice | BackOffice |
|--------|-------------|------------|
| **Modèle** | `FrontOffice/models/` : `Materiel.php`, `Location.php` | réutilise `FrontOffice/models/` |
| **Vue** | `FrontOffice/views/` : `catalogue`, `louer`, `mes-locations`, `layout`, `includes/`, `assets/` (CSS et JS communs) | `BackOffice/views/` : `dashboard`, `materiels`, `materiel`, `locations`, `location`, `layout`, `includes/sidebar` |
| **Contrôleur** | `FrontOffice/controllers/` : `MaterielController.php`, `LocationController.php` (PDO, validation, règles métier) | `BackOffice/controllers/` : `DashboardController.php`, `MaterielAdminController.php`, `LocationAdminController.php` (réutilisent ceux du FrontOffice) |

- Points d'entrée (routeurs `?page=`) : `FrontOffice/index.php` et `BackOffice/index.php` · configuration : `config.php`
- Les anciennes adresses `index.php` et `admin.php` (racine du module) redirigent vers ces deux routeurs.
- **Entités liées par jointure** : **Matériel** (1) → **Location** (N), clé étrangère `location.idMateriel` → `materiel.idMateriel`
- Base de données : `terraq_location` (script `database/terraq_location.sql`)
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
| **FrontOffice** `FrontOffice/index.php` | tout le monde | catalogue avec recherche, filtre par catégorie, exemplaires libres aujourd'hui |
| | **Agriculteur, Client** (connecté) | louer (création), **mes locations** : modifier ou annuler avant le début |
| **BackOffice** `BackOffice/index.php` | **Administrateur** | tableau de bord, **CRUD du matériel**, **CRUD des locations**, changement de statut |

Les comptes et les rôles viennent du **module Utilisateurs** (connexion commune à tout TERRAQ).

## Règles métier

- **Simples** : nom du matériel unique (3 à 100 caractères) ; prix par jour > 0 ; 1 à 100 exemplaires ; quantité louée ≥ 1 ; la location ne commence pas dans le passé ; la fin est après le début ; 60 jours au maximum ; un membre ne modifie/annule que **ses** locations et seulement **avant leur début** ; on ne supprime pas un matériel qui a des locations (on le rend indisponible).
- **Avancées** (fonctionnalité propre au module) :
  1. **Disponibilité sur la période** : avant d'accepter une location, on calcule jour par jour le nombre d'exemplaires déjà réservés (périodes qui se chevauchent, hors locations annulées). Si la quantité demandée dépasse les exemplaires libres, la location est refusée (« Seulement 1 exemplaire libre sur cette période »). On ne peut pas non plus baisser le stock sous les réservations futures.
  2. **Montant calculé automatiquement** : jours × prix par jour × quantité, avec **10 % de remise dès 7 jours** (calcul affiché en direct en JavaScript et refait en PHP).
  3. **Période automatique** : à venir / en cours / terminée selon la date du jour.

## Contrôle de saisie

- **JavaScript** : `FrontOffice/views/assets/js/validation.js` (règles `data-rules` : required, min, max, entier, prix, date, notpast, after).
- **PHP** : `valider()` dans `FrontOffice/controllers/MaterielController.php` et `FrontOffice/controllers/LocationController.php`.

## Sécurité

Connexion commune (session TERRAQ), rôle vérifié à chaque page, jeton **CSRF** sur chaque formulaire POST, requêtes préparées **PDO**, échappement `htmlspecialchars` (`e()`).

## Arborescence

```
location_materiel/
├── index.php, admin.php   ← anciennes adresses : redirigent vers FrontOffice/ et BackOffice/
├── config.php             ← PDO Singleton, session commune, règles (remise, durée max), CSRF
├── database/terraq_location.sql
├── FrontOffice/           ← visiteur, agriculteur, client
│   ├── index.php          ← routeur ?page=catalogue | louer | mes-locations
│   ├── controllers/       ← C : MaterielController, LocationController (PDO, validation, règles métier)
│   ├── models/            ← M : Materiel, Location (attributs privés + getters/setters)
│   └── views/             ← V : layout, catalogue, louer, mes-locations
│       ├── includes/      ← head, navbar, flash, scripts (atelier Template)
│       └── assets/        ← css/location.css, js/validation.js (communs aux deux espaces)
└── BackOffice/            ← administrateur
    ├── index.php          ← routeur ?page=dashboard | materiels | materiel | locations | location
    ├── controllers/       ← C : DashboardController, MaterielAdminController, LocationAdminController
    └── views/             ← V : layout, dashboard, materiels, materiel, locations, location
        └── includes/      ← sidebar
```

## Lancer le module

1. Importer `database/terraq_location.sql` (ou le script commun `database/terraq_integration.sql`).
2. Ouvrir `location_materiel/` depuis le portail. Pour louer : `salma@terraq.tn` ou `mariem@mail.tn` ; BackOffice : `admin@terraq.tn` (mot de passe `Terraq@2026`).
