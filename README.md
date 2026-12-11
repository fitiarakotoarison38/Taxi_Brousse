# Flight PHP MVC

Squelette MVC minimal avec Flight PHP 3, Composer et des vues PHP.

## Installation

```sh
composer install
```

## Tests

Les contrôles automatisés principaux se lancent depuis la racine :

```sh
php tests/database_migration.php
php tests/security_flows.php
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

## Comptes, vérification et sécurité

L'inscription crée exclusivement un compte `utilisateur`. Le rôle est défini
côté serveur et ne peut pas être envoyé dans le formulaire, ce qui évite qu'un
visiteur se donne des privilèges. Les mots de passe sont stockés avec
`password_hash()` et vérifiés avec `password_verify()`.

Le script `database/seed.sql` ajoute un compte administrateur de démonstration :

- e-mail : `admin@taxibrousse.test`
- mot de passe : `Admin123!`

Après le premier démarrage de l'application, exécutez `database/seed.sql` dans
DBeaver pour créer ce compte et les données de test associées.

Une inscription crée un compte non vérifié. Dans le prototype local, les liens
de vérification et de réinitialisation sont écrits dans
`storage/mail-outbox.jsonl`, un fichier local ignoré par Git. Ce mode est destiné
au développement uniquement : protégez ce fichier et ne le publiez pas. Chaque
lien est aléatoire, stocké sous forme hachée en base, expire (24 heures pour
vérifier une adresse, 1 heure pour réinitialiser un mot de passe) et ne peut
servir qu'une fois. Trois demandes au maximum sont acceptées par adresse et par
fonction sur une période d'une heure. Les réponses aux demandes ne révèlent pas
si l'adresse existe. Pour configurer une URL de développement différente,
définissez `TAXI_BROUSSE_BASE_URL`; une clé applicative stable peut être fournie
dans `TAXI_BROUSSE_SECRET`.

L'accès aux pages métier est refusé tant que l'adresse n'est pas vérifiée. Le
profil permet de changer de nom, de mot de passe (après vérification de l'ancien)
et de demander un changement d'adresse; la nouvelle adresse ne remplace
l'ancienne qu'après confirmation. Les changements de rôle ne sont accessibles
qu'à un administrateur.

Seules les pages d'authentification, de demande de lien et de confirmation sont
accessibles sans session. Toutes les autres routes exigent une session avec
adresse vérifiée. `/administration` et `/admin/journal` sont réservées au rôle
administrateur. Les changements de statut, annulations, mises en corbeille et
restaurations de commandes sont également réservés à l'administrateur. Une
commande créée commence « en attente »; seul l'administrateur peut la confirmer
ou l'annuler.

Le journal `/admin/journal` est paginé et filtrable par action, utilisateur et
date. Il conserve les événements sensibles sans enregistrer mots de passe ni
jetons. L'historique des statuts d'une commande est affiché sur son détail. Ce
prototype n'est pas une configuration de production : l'envoi réel d'e-mails,
les protections contre les abus distribués et les règles de conservation des
journaux doivent être définis avant un déploiement public.

## Structure

- `public/` : point d'entrée HTTP et configuration des réécritures
- `routes/` : définition des routes Flight
- `app/Controllers/` : contrôleurs
- `app/Models/` : modèles et accès aux données
- `app/Views/` : vues Twig et layouts
- `app/Database/` : connexion SQLite
- `database/schema.sql` : tables métier, comptes, jetons temporaires, journal d'audit et historique de statut des commandes
- `docs/maquettes/` : maquettes SVG des écrans principaux
- `docs/maquettes.md` : charte graphique et maquettes textuelles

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
La corbeille permet aussi à un administrateur de supprimer définitivement une
commande sans paiement effectué. Les réservations et l’historique liés sont
alors supprimés dans la même transaction et l’action est inscrite au journal.

## Niveau 3 — confort et robustesse

Le tableau de bord affiche les alertes calculées côté SQLite : trajets dont il
reste cinq places ou moins et commandes en attente dont le départ est déjà passé.
Chaque alerte contient une icône, du texte et un lien vers la liste filtrée.

Le profil permet d’enregistrer une préférence de langue (`fr` ou `en`) et
l’activation des notifications. Ces préférences sont conservées dans la table
`user_preferences` et retrouvées au rendu après reconnexion. La langue anglaise
traduit les libellés principaux de navigation et du tableau de bord; le reste
des pages demeure en français. La préférence de notification affiche ou masque
les alertes du tableau de bord; aucune notification externe n’est envoyée.

Lors de la création d’une commande, une bannière informe l’utilisateur de la
perte de réseau, conserve le brouillon en session navigateur et propose un
bouton Réessayer. La soumission utilise une clé d’idempotence stockée côté
serveur afin qu’une répétition identique ne crée pas une seconde commande.
Les autres formulaires ne bénéficient pas encore d’une reprise automatique
après un échec réseau.

## Fonctions restant à valider ou compléter

- Tester manuellement sur un navigateur la création de commande hors ligne,
  la conservation du brouillon et le nouvel essai après reconnexion.
- Vérifier sur deux navigateurs que la langue enregistrée est bien retrouvée.
- Tester visuellement les écrans sur téléphone et ordinateur.
- Vérifier les droits de toutes les routes métier et les comptes de démonstration
  avant toute présentation ou déploiement.
- Traduire le contenu des pages au-delà des principaux libellés de navigation.
- Relier la préférence de notifications à un vrai mécanisme de notification.

## Recherche et navigation des listes

Les listes des lignes, trajets et commandes proposent une recherche, des filtres
et un tri croissant ou décroissant. Les résultats sont chargés côté serveur par
pages de dix éléments; les critères restent conservés lors du changement de page.

## Gestion des clients

Ouvrez http://127.0.0.1:8000/clients pour ajouter, consulter, modifier ou supprimer
des clients. Cette première version utilise la table SQLite `passagers` pour les
clients du taxi-brousse. Un client lié à une réservation ne peut pas être supprimé.

L’inscription, la connexion et la déconnexion sont disponibles. Les routes de
gestion nécessitent une session et `/administration` vérifie le rôle
administrateur. Les rôles spécifiques aux autres actions restent à compléter.
Ne déployez pas l’application sur un réseau avant d’avoir finalisé ces règles
et leur couverture.

Le compte administrateur de démonstration (`admin@taxibrousse.test` /
`Admin123!`) est réservé au développement; remplacez ou désactivez-le avant
tout déploiement.
