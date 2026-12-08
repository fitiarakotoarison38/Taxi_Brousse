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

Si le port 8000 est déjà occupé, arrêtez l'ancien serveur PHP avec :

```sh
lsof -i :8000
kill NUMERO_DU_PID
```

## Comptes et droits

L'inscription crée exclusivement un compte `utilisateur`. Le rôle est défini
côté serveur et ne peut pas être envoyé dans le formulaire, ce qui évite qu'un
visiteur se donne des privilèges. Les mots de passe sont stockés avec
`password_hash()` et vérifiés avec `password_verify()`.

Un compte administrateur de démonstration est créé automatiquement :

- e-mail : `admin@taxibrousse.test`
- mot de passe : `Admin123!`

La page `/passagers` est réservée aux personnes connectées et `/administration`
est réservée à l'administrateur. En tant que projet en cours, les actions de
création/modification/suppression et les droits spécifiques du gestionnaire
seront ajoutés à l'étape suivante.

## Structure

- `public/` : point d'entrée HTTP et configuration des réécritures
- `routes/` : définition des routes Flight
- `app/Controllers/` : contrôleurs
- `app/Models/` : modèles et accès aux données
- `app/Views/` : vues Twig et layouts
- `app/Database/` : connexion SQLite
- `database/schema.sql` : tables SQLite, comptes et données de démonstration
- `docs/maquettes.md` : charte et maquettes textuelles des écrans principaux
