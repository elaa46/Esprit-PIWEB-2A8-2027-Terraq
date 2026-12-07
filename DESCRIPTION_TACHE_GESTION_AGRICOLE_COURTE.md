# Ma tâche – Gestion des exploitations et des parcelles

## 1. Présentation

Dans le projet **Gestion Agricole**, ma tâche concerne la gestion des exploitations et des parcelles. L’objectif est de permettre à l’Administrateur et à l’Agriculteur de consulter, ajouter, modifier et supprimer ces informations.

## 2. Les deux entités et leur relation

La table **exploitation** contient les informations des fermes, comme le nom, la localisation et la surface totale. La table **parcelle** contient les informations des terrains cultivés, comme le nom, la culture, la surface et le type de sol.

La relation entre ces deux tables est **One-to-Many (1:N)** : une exploitation peut contenir plusieurs parcelles, mais chaque parcelle appartient à une seule exploitation. Le lien est assuré par la clé étrangère `exploitation_id` dans la table `parcelle`.

## 3. Les deux requêtes avec jointure

La première requête permet d’afficher les exploitations avec le nom de leur propriétaire et des informations sur leurs parcelles. Elle relie les tables **exploitation**, **users** et **parcelle**.

La deuxième requête permet d’afficher les parcelles avec le nom de leur exploitation et celui de l’agriculteur propriétaire. Elle relie les tables **parcelle**, **exploitation** et **users**.

La **jointure (JOIN)** permet donc de récupérer dans un même résultat des informations qui se trouvent dans plusieurs tables liées.

## 4. Les fonctionnalités CRUD

Le module permet de réaliser les quatre opérations CRUD : **Create** pour ajouter, **Read** pour afficher, **Update** pour modifier et **Delete** pour supprimer. Ces opérations sont disponibles pour les exploitations et les parcelles, dans le Back Office et le Front Office.

L’Administrateur peut gérer les données de tous les agriculteurs. L’Agriculteur peut gérer uniquement ses propres exploitations et parcelles.

## 5. Les règles métier

Les surfaces et le périmètre doivent être positifs. La somme des surfaces des parcelles ne doit pas dépasser la surface totale de l’exploitation. Un agriculteur ne peut pas modifier les données d’un autre agriculteur. Une exploitation qui contient encore des parcelles ne peut pas être supprimée.

## 6. Le contrôle de saisie

Les formulaires utilisent des contrôles HTML et JavaScript pour aider l’utilisateur à saisir des informations correctes. Le PHP vérifie aussi les données côté serveur avant leur enregistrement, car les contrôles JavaScript peuvent être contournés.

## 7. PDO et organisation du projet

PDO permet à PHP de communiquer avec MySQL et d’exécuter les requêtes préparées. Le projet utilise une organisation MVC : les **Models** représentent les données, les **Controllers** gèrent les actions et les règles métier, et les **Views** affichent les pages. La configuration et la connexion à la base se trouvent dans le dossier `config`.

## 8. Comment lancer le module

Il faut démarrer **Apache** et **MySQL** dans XAMPP, puis ouvrir le projet dans le navigateur avec son adresse locale. Dans l’installation actuelle, le site est accessible à l’adresse `http://localhost/gestion_agricole/gestion_agricole/` et la base de données peut être consultée avec phpMyAdmin à l’adresse `http://localhost/phpmyadmin`.

## 9. Exemple de démonstration

On peut créer une exploitation de 2 000 m², puis ajouter deux parcelles de 500 m² et 800 m². Il reste alors 700 m² disponibles. Si l’utilisateur essaie d’ajouter une parcelle de 900 m², l’application doit refuser l’opération. Cet exemple montre la règle métier qui contrôle la surface disponible.

## Conclusion

Ce module permet de gérer les exploitations et les parcelles, de relier leurs informations avec des jointures SQL et de contrôler les données saisies. Il met en pratique le CRUD, les règles métier, MVC, la POO et PDO.
