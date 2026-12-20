# Rapport de coaching — Gestion Agricole

## 1. Présentation

Le module Gestion Agricole aide l'agriculteur à structurer son exploitation en plusieurs parcelles. L'exploitation représente la ferme globale ; une parcelle est une partie de cette exploitation caractérisée par une culture, une surface, un périmètre et un type de sol.

## 2. Entités et associations

- `User` : compte applicatif avec nom, e-mail, hash du mot de passe et rôle.
- `Exploitation` : exploitation possédée par un utilisateur agriculteur.
- `Parcelle` : parcelle appartenant à une exploitation.
- Cardinalités : User 1—N Exploitation ; Exploitation 1—N Parcelle.
- Clés étrangères : `exploitation.user_id` et `parcelle.exploitation_id`.

Les diagrammes de cas d'utilisation, de classes et ERD sont dans `DIAGRAMMES.md`.

## 3. Architecture et POO

Le projet suit une organisation MVC simplifiée séparée en `FrontOffice/` (pages de l’agriculteur, avec `models/`, `views/` et `controllers/`) et `BackOffice/` (pages de l’administrateur, avec `views/` et `controllers/`). `config/` contient la connexion et les fonctions communes ; `FrontOffice/views/includes/` les éléments communs et `FrontOffice/views/assets/` les fichiers CSS/JavaScript.

Les classes `User`, `Exploitation` et `Parcelle` sont des objets métier : propriétés privées, constructeur, getters et setters. Conformément au workshop décrit par la consigne, les requêtes PDO SQL sont placées dans les contrôleurs.

## 4. Fonctionnalités

- CRUD des utilisateurs, exploitations et parcelles.
- Authentification, inscription agriculteur et déconnexion.
- Rôles Admin/Agriculteur et contrôle d'accès.
- Interfaces agriculteur et administrateur.
- Jointure Parcelle–Exploitation et filtrage par exploitation.

## 5. Règles métiers simples implémentées

- Champs obligatoires et e-mail valide.
- Mot de passe hashé et politique minimale de complexité.
- Surface et périmètre strictement positifs.
- Parcelle rattachée à une exploitation accessible.
- La somme des surfaces des parcelles ne dépasse pas la surface de l'exploitation.
- Une exploitation avec parcelles ne peut pas être supprimée directement.
- Un agriculteur ne consulte que ses propres données.
- Protection contre la suppression/déclassement du dernier administrateur.

## 6. Règles avancées commencées et implémentées

1. **Alerte de capacité** : alerte lorsque la surface restante est inférieure ou égale à 10 % de la surface totale.
2. **Statistiques agricoles** : nombre d'exploitations, nombre de parcelles, surface totale cultivée et répartitions par culture et type de sol.
3. **Suggestions selon le sol** : suggestions pédagogiques de cultures à examiner selon le type de sol renseigné. Elles sont indicatives et ne remplacent pas une analyse agronomique locale.

## 7. Sécurité et validation

- PDO et requêtes préparées.
- `password_hash()` / `password_verify()`.
- Cookie de session HttpOnly, SameSite=Lax et Secure en HTTPS.
- Régénération de l'identifiant de session après connexion.
- Expiration après 30 minutes d'inactivité.
- Jetons CSRF sur les requêtes POST.
- Contrôle de rôle et de propriété des données côté serveur.
- Validation HTML/JavaScript et validation PHP.

## 8. Installation

Consulter le `README.md` pour installer le projet sous XAMPP et créer le premier compte administrateur via `setup.php`.

## 9. Travail collaboratif à prouver

Le code comprend un workflow proposé et un CSV de tâches. Le groupe doit encore créer/vérifier son dépôt réel, le Project Board, les issues, les collaborateurs, les branches, les Pull Requests et les commits individuels. Ces éléments ne peuvent pas être démontrés par la seule présence du ZIP.
