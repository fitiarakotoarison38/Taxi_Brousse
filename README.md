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

## Tableau de bord

La page d’accueil affiche les trajets planifiés à venir, leur taux d’occupation,
les commandes en attente, confirmées ou annulées, ainsi que les cinq prochains
départs. Les revenus ne sont pas affichés, car le traitement des paiements reste
à définir.

## Gestion des lignes et des trajets

Ouvrez http://127.0.0.1:8000/lignes pour créer, consulter, modifier et supprimer
les lignes. La saisie d’une ligne crée ses gares si elles n’existent pas encore.
Une ligne utilisée par un trajet ne peut pas être modifiée ou supprimée.

Ouvrez http://127.0.0.1:8000/trajets pour gérer les trajets. Chaque trajet
nécessite une ligne, un véhicule et un chauffeur existants. Un trajet ayant des
commandes ou des réservations ne peut pas être supprimé. Les URL inconnues et
les identifiants inexistants affichent une page 404.

## Données de test SQLite

Démarrez l’application une première fois pour créer les tables, puis ouvrez
`database/taxi_brousse.sqlite` dans DBeaver et exécutez le script
`database/seed.sql`. Il ajoute trois trajets, quatre commandes et sept
places réservées avec leurs acheteurs et passagers. Le script peut être relancé
sans dupliquer ces données de test. Il fournit aussi les véhicules et chauffeurs
nécessaires pour créer des trajets.

## Gestion des commandes

Ouvrez http://127.0.0.1:8000/commandes pour consulter les commandes, en créer,
les modifier ou les annuler. Une commande porte sur un seul trajet et peut
contenir plusieurs places; l’acheteur et les passagers sont choisis séparément.
L’annulation conserve la commande et ses réservations dans l’historique, tout
en libérant les places. La page `/commandes/historique` regroupe les commandes
annulées; `/commandes/corbeille` permet de retrouver les commandes mises à la
corbeille et de les restaurer. La mise en corbeille libère les places et
conserve les états précédents; la restauration réactive les places seulement
si elles sont toujours disponibles. Une commande avec un paiement effectué ne
peut pas être modifiée, annulée, mise à la corbeille ou restaurée.

## Recherche et navigation des listes

Les listes des lignes, trajets et commandes proposent une recherche, des filtres
et un tri croissant ou décroissant. Les résultats sont chargés côté serveur par
pages de dix éléments; les critères restent conservés lors du changement de page.

## Gestion des clients

Ouvrez http://127.0.0.1:8000/clients pour ajouter, consulter, modifier ou supprimer
des clients. Cette première version utilise la table SQLite `passagers` pour les
clients du taxi-brousse. Un client lié à une réservation ne peut pas être supprimé.

Les contrôles d’authentification et de rôle ne sont pas encore implémentés.
N’exposez pas ces opérations sur un réseau avant d’avoir ajouté ces protections.
