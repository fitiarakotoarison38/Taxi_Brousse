# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | RAKOTOARIOSON Mino Fitia Sylvanoh |
| ETU 1 (numéro étudiant du membre 1) | ETU004059 |
| Membre 2 (nom, prénom) | RAZAFINDRAKOTO Aristide |
| ETU 2 (numéro étudiant du membre 2) | ETU004143 |
| Contexte choisi (gargote, papeterie, autre) | Taxi Brousse |
| Nom du projet | Taxi Brousse |
| Adresse du dépôt Git | https://github.com/fitiarakotoarison38/Taxi_Brousse |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :**
La vérification SMTP reste simulée par la boîte locale `storage/mail-outbox.jsonl`,
certains parcours HTTP doivent être rejoués par le binôme et les protections
contre les abus distribués ainsi que les règles de conservation du journal
restent à définir pour un déploiement public.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 11/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 11/12/2026 |
| 3 | Préférences de l'utilisateur | Terminé | 11/12/2026 |
| 4 | Gestion de la perte de connexion | En cours (code en place, test navigateur à faire) | — |
| 5 | Contrôle qualité final | En cours (vérifications manuelles restantes) | — |
| 6 | Jalon final du niveau 3 et démonstration | En cours (démonstration à réaliser) | — |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `supprimee_le` est rempli) | [x] | 11/12/2026 | Les deux |
| Restauration d'un élément | [x] | 11/12/2026 | Les deux |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11/12/2026 | Les deux |
| Restauration et suppression définitive écrites dans le journal | [x] | 11/12/2026 | Les deux |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11/12/2026 | Les deux |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Dans ce projet, l'élément restauré est une commande. Ses réservations reprennent
leur statut précédent uniquement si elles ne sont pas annulées. Si une place
est devenue indisponible ou a été prise, la restauration est refusée afin
d'éviter une double réservation. Les places annulées lors de la mise en
corbeille restent annulées.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non, aucun délai n'est prévu dans l'application. Une vidange automatique
pourrait supprimer définitivement des commandes encore nécessaires pour une
réclamation ou une vérification. Un délai de 30 jours pourrait être retenu plus
tard, à condition d'afficher une date d'expiration, de conserver un état
temporaire pour les actions en cours et de réserver cette purge à l'administrateur.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de places restantes faibles (adaptation du stock, seuil de 5) | [x] | 11/12/2026 | Les deux |
| Alerte de commandes en retard | [x] | 11/12/2026 | Les deux |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11/12/2026 | Les deux |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11/12/2026 | Les deux |
| Calcul des alertes réalisé côté base de données | [x] | 11/12/2026 | Les deux |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : le modèle ne
  gère pas de stock de produits; l'adaptation taxi-brousse alerte lorsqu'il
  reste 5 places ou moins sur un trajet.
- Critère d'une commande en retard : commande `en_attente` non supprimée dont
  la date de départ du trajet est passée.

**Requête SQL de l'alerte de places restantes faibles (à coller) :**

Cette requête reprend l'adaptation du stock aux places restantes d'un trajet :

```sql
SELECT trajets.id,
       vehicules.immatriculation,
       vehicules.capacite,
       vehicules.capacite - COUNT(reservations.id) AS places_restantes
FROM trajets
INNER JOIN vehicules ON vehicules.id = trajets.vehicule_id
LEFT JOIN reservations
    ON reservations.trajet_id = trajets.id
   AND reservations.statut <> 'annulee'
WHERE trajets.statut = 'planifie'
  AND trajets.date_depart >= datetime('now', 'localtime')
GROUP BY trajets.id, vehicules.immatriculation, vehicules.capacite
HAVING vehicules.capacite - COUNT(reservations.id) <= 5
ORDER BY places_restantes, trajets.date_depart, trajets.id;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 11/12/2026 | Les deux |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 11/12/2026 | Les deux |
| Activation et désactivation des notifications (affichage des alertes du tableau de bord) | [x] | 11/12/2026 | Les deux |
| Préférences enregistrées côté serveur | [x] | 11/12/2026 | Les deux |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | … | … |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Les libellés principaux de navigation et du tableau de bord sont conditionnés
par la préférence `fr` ou `en` dans Twig, et l'attribut `lang` de la page suit
ce choix. Les autres textes restent en français; une traduction complète
nécessiterait de regrouper les chaînes dans des fichiers de langue.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsque le navigateur passe hors ligne | [x] | 11/12/2026 | Test local navigateur |
| Saisie du formulaire conservée après l'échec d'envoi | [ ] | … | À tester sur une commande |
| Bouton pour réessayer après l'échec d'envoi | [ ] | … | À tester sur une commande |
| Détection de l'état en ligne ou hors ligne | [x] | 11/12/2026 | Test local navigateur |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 11/12/2026 | Les deux |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Dans le navigateur, la connexion administrateur, la page de profil, le
changement temporaire de langue et de notifications, ainsi que l'apparition de
la bannière hors ligne ont été vérifiés. Les préférences ont ensuite été
remises en français avec les alertes activées. La corbeille et le journal
s'ouvrent correctement. Le tableau de bord a été contrôlé en vue responsive à
320, 375 et 1366 pixels sans débordement horizontal. La base locale ne contient
aucun trajet ni commande :
la soumission hors ligne, le nouvel essai, la suppression définitive et les
alertes sur données réelles restent donc à tester après ajout de données de test.
Automatiquement, la clé d'idempotence renvoie la commande initiale lors d'un
réessai identique et refuse une charge utile différente.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Un nouvel essai peut recréer une commande si le premier envoi a atteint le
serveur mais que la réponse réseau a été perdue.
Pour éviter cela, le serveur doit associer chaque soumission à un jeton
idempotent conservé pendant la fenêtre de traitement; les répétitions ayant
le même jeton doivent retourner le résultat initial, pas créer une nouvelle
ligne. Côté formulaire, désactiver temporairement le bouton après l'envoi.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Scripts `schema.sql` et `seed.sql` appliqués à une base SQLite vierge, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques (migration, sécurité, préférences, idempotence, alertes et suppression définitive)

**Faiblesses connues du projet, expliquées honnêtement :**
Le code des fonctions de confort est en place, mais la perte de connexion et
l'affichage multi-écrans restent à tester manuellement. Seuls les libellés
principaux sont traduits; la préférence de notification masque ou affiche les
alertes du tableau de bord, sans envoi externe. L'envoi des e-mails reste
simulé. La revue générale des droits et la démonstration finale restent à faire.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration et fonctions restantes)
- [x] `schema.sql` et `seed.sql` vérifiés sur une base SQLite vierge
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de places restantes faibles et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : https://github.com/fitiarakotoarison38/Taxi_Brousse/commit/ba4b6df1665f0a21f74e534a3f1c027bca4a6339**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Document de suivi | GitHub Copilot, VS Code | Rédiger une première version du suivi partie 2 à partir du dépôt et de la partie 1 | Comparer les fonctions avec les routes, modèles, vues et schéma avant chaque coche | Conserver uniquement les fonctions effectivement présentes et laisser les fonctions absentes à faire |
| Partie 2 | Assistant IA dans VS Code | Implémenter les fonctions de confort demandées et mettre à jour le README et le suivi | Tests PHP de migration et de sécurité, validation syntaxique PHP/JavaScript et vérification de diff | Conserver les limites honnêtes : essais manuels multi-navigateurs, mobile et hors ligne non réalisés |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une réponse antérieure pouvait affirmer qu'une fonction existait simplement
parce qu'une route ou une intention était mentionnée dans la documentation.
Pour la repérer, il faut vérifier le contrôleur, le modèle, la vue, le schéma
et idéalement tester la route avec un navigateur ou un script HTTP.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Le hachage des jetons est compris comme une mesure qui empêche l'utilisation
d'un jeton connu uniquement parce que sa valeur est visible dans la base. Les
liens contiennent le secret aléatoire, tandis que la base conserve une empreinte
calculée afin qu'une fuite en lecture de la base ne permette pas directement
d'utiliser les liens.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | 30 minutes | Rédaction de l'état réel de la partie 2 dans le document de suivi | Finaliser les fonctions absentes, réaliser les essais de corbeille et les nouvelles fonctions | Accès à certaines informations de séance du binôme et aux tests manuels à rejouer |
| 11/12/2026 | Non chronométrée | Ajout des fonctions de partie 2, tests automatisés, connexion et contrôles navigateur du profil, de la bannière hors ligne, de la corbeille, du journal et du responsive | Tester la création de commande hors ligne avec un trajet de test, vérifier dans un autre navigateur et sur téléphone, puis faire la démonstration | La base actuelle ne contient aucun trajet ni commande pour tester les parcours métier complets |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004059) — RAKOTOARIOSON Mino Fitia Sylvanoh | Relire les flux de comptes et la vérification des données liées à la corbeille; présenter les choix de sécurité. |
| Membre 2 (ETU004143) — RAZAFINDRAKOTO Aristide | Relire le journal, les actions de corbeille et les règles d'accès; vérifier les données restaurées. |

---

## Bilan final du projet

**Points réussis :** La corbeille des commandes, restauration avec vérification
de disponibilité, suppression définitive tracée, alertes SQL, préférences
persistantes et protection idempotente sont ajoutées. Les tests de migration
et de sécurité passent.

**Difficultés principales du projet :** Valider en conditions réelles l'interface
hors ligne et les préférences entre navigateurs, achever la traduction et la
revue des droits, et présenter clairement que les places par trajet remplacent
la notion de stock de produits.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :**
Une route doit toujours vérifier l'identité, le rôle et les données reçues avant
d'accéder à SQLite. Les formulaires exigent une validation serveur, des jetons
CSRF ou équivalents, des transactions pour les opérations liées et des retours
compris par l'utilisateur. Le modèle centralise les requêtes préparées et les
règles métier.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :**
L'usage doit passer d'une aide ponctuelle à une vérification progressive : lire
le code produit, tester les cas limites, comparer avec les tests du dépôt et
savoir expliquer les choix. Les deux membres doivent pouvoir reprendre et
présenter chaque modification.

**Points à reprendre avec l'enseignant :** Confirmer que l'alerte de places
restantes constitue l'adaptation acceptable de l'alerte de stock, et préciser
les attentes de traduction complète, d'utilisation des préférences de
notifications et de validation hors ligne.
