# Flight PHP MVC

Squelette MVC minimal avec Flight PHP 3, Composer et des vues PHP.

## Installation

```sh
composer install
```

Au premier démarrage, l’application crée automatiquement la base SQLite
`database/taxi_brousse.sqlite` à partir de `database/schema.sql`.

## Démarrage

```sh
composer start
```

Ouvrez ensuite http://127.0.0.1:8000. Le serveur de développement sert le dossier `public/`.

## Structure

- `public/` : point d'entrée HTTP et configuration des réécritures
- `routes/` : définition des routes Flight
- `app/Controllers/` : contrôleurs
- `app/Models/` : modèles et accès aux données
- `app/Views/` : vues Twig et layouts
- `app/Database/` : connexion SQLite
- `database/schema.sql` : tables SQLite `gares`, `lignes`, `vehicules`, `chauffeurs`, `trajets`, `passagers`, `commandes`, `reservations` et `paiements`

## Consultation des trajets

Ouvrez http://127.0.0.1:8000/trajets pour consulter les trajets enregistrés et
leurs détails. Si aucun trajet n’est enregistré, la page présente un état vide.
Les URL inconnues et les identifiants de trajet inexistants affichent une page
404.

## Données de test SQLite

Démarrez l’application une première fois pour créer les tables, puis ouvrez
`database/taxi_brousse.sqlite` dans DBeaver et exécutez le script
`database/test_data.sql`. Il ajoute trois trajets, quatre commandes et sept
places réservées avec leurs acheteurs et passagers. Le script peut être relancé
sans dupliquer ces données de test.

## Gestion des clients

Ouvrez http://127.0.0.1:8000/clients pour ajouter, consulter, modifier ou supprimer
des clients. Cette première version utilise la table SQLite `passagers` pour les
clients du taxi-brousse. Un client lié à une réservation ne peut pas être supprimé.

Les contrôles d’authentification et de rôle ne sont pas encore implémentés.
N’exposez pas ces opérations sur un réseau avant d’avoir ajouté ces protections.
