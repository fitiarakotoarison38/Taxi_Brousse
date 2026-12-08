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
- `database/schema.sql` : tables SQLite `gares`, `lignes`, `vehicules`, `chauffeurs`, `trajets`, `passagers`, `reservations` et `paiements`
