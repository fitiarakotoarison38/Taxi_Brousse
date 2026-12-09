# Répartition des tâches — Application Taxi Brousse

## Contexte et modèle retenus

L’application aide une petite structure de taxi-brousse à gérer ses clients,
ses trajets et les réservations saisies par le personnel.

| Entité du cahier des charges | Adaptation proposée |
|---|---|
| `User` | Compte du personnel et rôle |
| `Customer` | Client ou passager |
| `Category` | Ligne entre deux gares |
| `Product` | Trajet programmé sur une ligne |
| `Order` | Commande d’un acheteur pour un seul trajet |
| `OrderLine` | Réservation d’une place et de son passager dans la commande |
| `AuditLog` | Journal des actions, en niveau avancé |

Le schéma SQLite utilise notamment `passagers`, `trajets`, `commandes` et
`reservations`. Une commande concerne un seul trajet et peut contenir plusieurs
places. `commandes.acheteur_id` désigne le client qui réserve, tandis que chaque
ligne de réservation (`reservations`) désigne le passager d’une place. Ce
modèle distingue donc l’acheteur des voyageurs et conserve les informations de
chaque siège dans une ligne séparée.

## Répartition équilibrée

Chaque membre prend en charge ses fonctionnalités de bout en bout : modèle de
données, logique serveur, pages, validation et tests. Ainsi, aucun membre n’est
limité uniquement à l’interface ou uniquement au serveur.

### Binôme A — Comptes, rôles et clients

- [ ] Concevoir l’entité `User`, l’inscription, la connexion, la déconnexion et
  les sessions.
- [ ] Définir et appliquer les droits des rôles aux routes et aux actions.
- [ ] Réaliser les pages et la logique de gestion des clients : liste, détail,
  création, modification et suppression avec confirmation.
- [ ] Réaliser le profil et le changement de mot de passe.
- [ ] Valider les formulaires côté serveur, protéger les actions et présenter
  clairement les erreurs et confirmations.
- [ ] Tester les parcours et les droits des comptes et des clients.
- [ ] En niveau avancé, étudier la réinitialisation du mot de passe et le
  journal des actions.

**Livrable du binôme A :** gestion complète des comptes, des rôles et des
clients, avec ses pages et ses tests.

### Binôme B — Lignes, trajets et commandes

- [x] Concevoir les entités correspondant aux lignes, trajets, commandes et
  lignes de commande.
- [x] Réaliser les pages et la logique de gestion des lignes et des trajets.
- [x] Réaliser la consultation des trajets et la création, la modification et
  l’annulation des commandes ou réservations.
- [x] Ajouter à ses listes la recherche, le tri, les filtres et la pagination.
- [x] Concevoir le tableau de bord et choisir des indicateurs utiles à l’activité.
- [x] Prévoir les résultats vides, les erreurs et les confirmations dans les
  pages de lignes, trajets et commandes.
- [x] Tester les parcours de consultation et de réservation.
- [x] En niveau avancé, étudier l’historique des commandes et la corbeille.

**Livrable du binôme B :** gestion complète des lignes, trajets et commandes,
avec ses pages, ses listes et ses tests.

## Travail partagé

- [ ] Choisir le contexte taxi-brousse et justifier chaque choix technique :
  langage, bibliothèques, méthode et outils.
- [ ] Concevoir ensemble le schéma des données, les relations, les attributs,
  les types, les clés et les contraintes.
- [ ] Établir ensemble la matrice des droits avant de protéger les routes.
- [ ] Définir les règles communes de navigation, de présentation et de messages.
- [ ] Relire et tester le travail de l’autre membre ; intégrer les fonctionnalités
  sans modifier les fichiers communs sans accord.
- [ ] Mettre à jour le `README.md` et préparer ensemble la démonstration.
- [ ] Chaque membre doit être capable de présenter l’ensemble du projet.

## Matrice des droits à décider et justifier

Cette matrice est une base de discussion, pas une décision définitive.

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir les pages de connexion et d’inscription | Oui | Oui | Oui | Oui |
| Consulter les trajets | À décider | Oui | Oui | Oui |
| Consulter et créer des clients | Non | Oui | Oui | Oui |
| Modifier des clients | Non | À décider | Oui | Oui |
| Supprimer des clients | Non | Non | Oui | Oui |
| Créer et gérer des commandes | Non | Oui | Oui | Oui |
| Gérer les lignes et les trajets | Non | Non | Oui | Oui |
| Voir le tableau de bord | Non | À décider | Oui | Oui |
| Gérer les comptes et les rôles | Non | Non | Non | Oui |

## Ordre et niveaux de réalisation

### Préparation commune

- Définir le parcours principal : trouver un trajet, saisir ou choisir un client,
  puis enregistrer une réservation.
- Décider si l’inscription est ouverte ou réservée au personnel.
- Finaliser le modèle de données et les règles d’accès.
- Chaque membre prépare ses réponses de recherche avec des sources.

### Niveau 1 — Socle

- **Binôme A :** inscription, connexion, déconnexion, rôles et gestion des
  clients (liste, détail, formulaire et suppression).
- **Binôme B :** navigation, routes principales, pages de trajets et traitement
  des adresses inexistantes.
- **Ensemble :** vérifier les droits et faire fonctionner le parcours principal.

### Niveau 2 — Application complète

- **Binôme A :** profil, changement de mot de passe et améliorations des listes
  de clients.
- **Binôme B :** lignes, trajets, commandes, recherche, tri, filtres, pagination
  et tableau de bord.
- **Ensemble :** harmoniser les formulaires, validations et retours utilisateur.

### Niveau 3 — Avancé, après validation du socle

- **Binôme A :** réinitialisation du mot de passe par courriel et étude du journal
  des actions.
- **Binôme B :** historique des commandes et corbeille.
- **Ensemble :** décider si le journal des actions et la suppression logique
  entrent dans le périmètre final.

## Recherche à répartir

Pour chaque piste ci-dessous, le membre responsable remet une réponse séparée
de **3 à 5 lignes**, avec au moins une source fiable. Chaque choix technique doit
être justifié. Toute valeur chiffrée doit être accompagnée de sa source.

| Binôme A — Comptes et clients | Binôme B — Trajets et commandes |
|---|---|
| Comment stocker un mot de passe en sécurité ? | Pagination côté client ou côté serveur ? |
| Quelle différence entre session et jeton ? | Comment trier et filtrer sans tout charger ? |
| Quelle différence entre authentification et autorisation ? | Que désigne le problème N+1 ? |
| Où vérifier les droits d’accès ? | Comment réagir à un identifiant inexistant ? |
| Où valider les données et comment éviter le double envoi ? | Suppression logique ou définitive ; que deviennent les données liées ? |
| Quelles modifications du compte demandent une vérification supplémentaire ? | Quels indicateurs choisir et quel graphique correspond à chaque donnée ? |
| Comment présenter une erreur sans détail technique ? | Comment définir un persona et un parcours utilisateur ? |
|  | Comment organiser le menu, choisir une identité visuelle et structurer les pages ? |
|  | Quelles recommandations suivre pour le contraste, les zones tactiles et les états des composants ? |
|  | Quels outils de maquette choisir et comment tester avec peu d’utilisateurs ? |

Les deux membres participent à la recherche, à la conception et à la
démonstration. Chacun relit les réponses de l’autre et sait en expliquer les
choix.


## Décisions ouvertes à consigner

- Un compte peut-il être créé par n’importe qui, ou uniquement par un
  administrateur ?
- Un visiteur peut-il consulter les trajets et les prix ?
- Un utilisateur peut-il modifier ou supprimer un client ?
- [x] Une commande peut contenir plusieurs places, mais concerne un seul trajet.
- [x] L’acheteur de la commande peut être distinct des passagers associés à
  chaque place.
- [x] Chaque place peut désigner son propre passager, distinct ou non de
  l’acheteur et des autres voyageurs.
- Le paiement est-il dans le périmètre demandé ou reste-t-il une extension ?
- [x] Les commandes sont annulées logiquement et conservées avec leurs
  réservations; les places sont libérées.
- [x] La corbeille des commandes est réversible; restaurer une commande réactive
  ses places seulement si elles sont encore disponibles.
- La suppression des clients est-elle logique ou définitive ?
- Le courriel de réinitialisation est-il configuré pour le niveau avancé ?
- [x] Le tableau de bord présente les trajets planifiés à venir, les places
  réservées par rapport à la capacité, les commandes par état et les prochains
  départs; les revenus sont exclus tant que le paiement n’est pas défini.


