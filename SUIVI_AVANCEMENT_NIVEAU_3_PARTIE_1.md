# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> État du projet au 11/12/2026. Les éléments nécessitant un essai du binôme
> sont indiqués comme tels; les tests automatiques et HTTP sont décrits selon
> leurs résultats réels.
> Les attributions individuelles ci-dessous répartissent la relecture et la
> présentation; elles ne prétendent pas identifier l'auteur de chaque ligne de code.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | RAKOTOARIOSON Mino Fitia Sylvanoh (fitiarakotoarison38) |
| ETU 1 (numéro étudiant du membre 1) | ETU004059 |
| Membre 2 (user git) | RAZAFINDRAKOTO Aristide (raza3182) |
| ETU 2 (numéro étudiant du membre 2) | ETU004143 |
| Contexte choisi (gargote, papeterie, autre) | Taxi Brousse |
| Nom du projet | Taxi Brousse |
| Adresse du dépôt Git | https://github.com/fitiarakotoarison38/Taxi_Brousse |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [ ] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur (recherche, tri et pagination des listes existants; tous les filtres demandés restent à compléter)
- [x] La suppression logique (`deleted_at`) fonctionne (corbeille réversible des commandes avec le champ `supprimee_le`)
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place (tableau de bord et profil présents; période et graphique manquants)
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :**  
Le modèle taxi-brousse ne définit ni prix par place ni total de commande; le
calcul demandé pour une boutique n'est donc pas applicable en l'état. La
recherche n'a pas de délai de déclenchement et des filtres par date ou catégorie
restent à décider. Le tableau de bord n'a pas de période sélectionnable ni de
graphique. La corbeille concerne les commandes, pas toutes les entités. Les
droits généraux sur les écritures métier et les résultats des parcours manuels
doivent encore être revus par le binôme.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé (mode e-mail simulé) | 11/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé (accès métier limité avant vérification) | 11/12/2026 |
| 3 | Journal des actions sensibles | Terminé (journal et filtres administrateur) | 11/12/2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 11/12/2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé (tests automatisés et vérifications HTTP locales) | 11/12/2026 |
| 6 | Jalon de la partie 1 | En cours, tests de démonstration et revue du binôme à terminer | — |

---

## Répartition du travail de la partie 1

La répartition ci-dessous partage les domaines de responsabilité. Le code a été
intégré dans le dépôt et les deux membres doivent le relire, le tester et être
capables de l'expliquer avant la remise.

| Membre | Domaine attribué pour la relecture, les essais et la présentation |
|---|---|
| Membre 1 — ETU004059, RAKOTOARIOSON Mino Fitia Sylvanoh | Flux de compte : mot de passe oublié, expiration et usage unique des jetons, vérification de l'adresse, renvoi et changement d'adresse; rejouer les tests de jetons et présenter les protections. |
| Membre 2 — ETU004143, RAZAFINDRAKOTO Aristide | Traçabilité : journal d'audit, accès administrateur, filtres et pagination; historique des statuts et transitions autorisées; vérifier que les changements de rôle sont journalisés et présenter les contrôles d'accès. |
| Les deux membres | Relire ensemble le schéma et les migrations, vérifier qu'aucun mot de passe ni jeton ne figure dans l'audit, tester les parcours HTTP, mettre à jour le README, expliquer le code généré et préparer la démonstration. |

Cette attribution est une répartition de travail pour terminer et valider la
partie. Elle ne constitue pas un relevé de contributions passées : noter les
essais réellement effectués et réattribuer les tâches si le binôme en décide
autrement.

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | ETU004059 (relecture et démonstration) |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/2026 | ETU004059 (relecture et tests) |
| Lien de réinitialisation envoyé (envoi simulé) | [x] | 11/12/2026 | ETU004059 (relecture et démonstration) |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | ETU004059 (relecture et tests) |
| Jeton à usage unique, invalidé après emploi | [x] | 11/12/2026 | ETU004059 (relecture et tests) |
| Message identique que le compte existe ou non | [x] | 11/12/2026 | ETU004059 (relecture et test HTTP à rejouer) |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | ETU004059 (relecture et tests) |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 60 minutes pour la
  réinitialisation; cela laisse le temps d'utiliser le lien tout en limitant
  la durée de validité d'un lien intercepté. Le lien de vérification d'adresse
  expire après 24 heures.
- Jeton stocké en clair ou haché, avec la raison : le jeton brut ne figure que
  dans le lien remis par la boîte simulée; la base ne conserve que son empreinte
  SHA-256. Un accès en lecture à la base ne suffit donc pas à réutiliser le lien.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi
  simulé pour le développement local dans `storage/mail-outbox.jsonl`. Le
  dossier est ignoré par Git et ne doit pas être publié; aucun service SMTP
  n'est configuré.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Un lien d'expiration limite la période pendant laquelle un lien divulgué peut
être utilisé.  
L'usage unique empêche de réutiliser le même lien après une réinitialisation.  
Le serveur vérifie et consomme le jeton dans une transaction avec le changement
de mot de passe.

**Limitation :** trois demandes maximum par adresse et par fonction sur une
heure. L'adresse est pseudonymisée par HMAC dans la table de limitation.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (`email_verified_at`) | [x] | 11/12/2026 | ETU004059 (relecture migration) |
| Lien de vérification envoyé à l'inscription | [x] | 11/12/2026 | ETU004059 (relecture et test HTTP) |
| Renvoi possible du lien | [x] | 11/12/2026 | ETU004059 (relecture et test HTTP à rejouer) |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/2026 | Les deux (relecture des règles d'accès) |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/2026 | ETU004059 (relecture et tests) |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/2026 | ETU004059 (relecture et tests) |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**  
Les pages de demande de vérification et de confirmation restent publiques; les
pages métier requièrent une session dont l'adresse est vérifiée. Un compte non
vérifié ne peut pas se connecter. Pour changer d'adresse, l'ancienne reste
active jusqu'à la validation du nouveau lien. Les comptes déjà présents dans la
base avant cette migration sont marqués vérifiés une seule fois afin de ne pas
les verrouiller lors de la mise à jour.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `audit_log` ajoutée au schéma | [x] | 11/12/2026 | ETU004143 (relecture schéma) |
| Connexions échouées enregistrées | [x] | 11/12/2026 | ETU004143 (relecture et test HTTP à rejouer) |
| Suppressions (définitives et mises en corbeille) enregistrées | [x] | 11/12/2026 | ETU004143 (relecture et tests) |
| Changements de rôle enregistrés | [x] | 11/12/2026 | ETU004143 (relecture et tests) |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | ETU004143 (relecture et test HTTP à rejouer) |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | ETU004143 (relecture et tests) |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | Les deux (test automatisé et revue à refaire) |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `auth.login_failed`, `auth.login_succeeded`, `auth.logout` | Repérer les tentatives de connexion et conserver une trace des ouvertures et fermetures de session sans écrire les identifiants saisis. |
| `account.registered`, `auth.email_verification_requested`, `auth.email_verified` | Retracer la création du compte et les changements de vérification. |
| `auth.password_reset_requested`, `auth.password_reset_completed`, `account.password_changed` | Tracer les opérations de sécurité du mot de passe sans enregistrer le mot de passe ni le jeton. |
| `account.email_change_requested`, `account.profile_updated` | Identifier les demandes de changement du profil et d'adresse. |
| `admin.user_role_changed` | Savoir quel administrateur a modifié un rôle et quels rôles ont été changés. |
| `client.deleted`, `ligne.deleted`, `trajet.deleted` | Tracer les suppressions définitives existantes des entités métier. |
| `commande.status_changed`, `commande.trashed`, `commande.restored` | Suivre les statuts et les actions réversibles concernant les commandes. |

Les détails d'audit sont sérialisés en JSON; aucun champ de mot de passe ou de
jeton n'est transmis au modèle d'audit. Les liens contenant les jetons ne sont
pas écrits dans ce journal.

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11/12/2026 | ETU004143 (relecture schéma) |
| Enregistrement automatique à chaque changement de statut | [x] | 11/12/2026 | ETU004143 (relecture et tests) |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/2026 | ETU004143 (relecture et tests) |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11/12/2026 | ETU004143 (relecture et test HTTP à rejouer) |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| Aucune commande | `en_attente` | Personnel authentifié avec e-mail vérifié, lors de la création |
| `en_attente` | `confirmee` | Administrateur uniquement |
| `en_attente` | `annulee` | Administrateur uniquement |
| `confirmee` | `annulee` | Administrateur uniquement |
| `annulee` | Aucun changement direct; une restauration de corbeille peut rétablir l'état précédent | Administrateur uniquement |
| Commande mise en corbeille (`annulee`) | Statut conservé avant corbeille, si les places sont encore disponibles | Administrateur uniquement |

Les transitions utilisent des routes POST protégées par jeton CSRF et un
contrôle de rôle côté serveur. Un utilisateur ordinaire ne peut pas contourner
la règle en envoyant directement une requête.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Réussi en test automatisé : un jeton expiré est invalide et ne change pas le mot de passe |
| Jeton de réinitialisation déjà utilisé | Refusé | Réussi en test automatisé : une deuxième consommation est refusée |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Même réponse générique constatée en HTTP pour une adresse connue et une inconnue |
| Plusieurs demandes rapprochées | Limite appliquée | Réussi en test automatisé : trois demandes admises, la quatrième refusée dans l'heure |
| Accès au journal avec un compte non administrateur | Refus (403) | Refus 403 vérifié par requête HTTP locale après connexion d'un utilisateur vérifié |
| Changement de statut non autorisé par un utilisateur | Refus | Refus 403 vérifié par requête HTTP locale; le parcours administrateur de confirmation et l'affichage de l'historique ont aussi réussi |

**Autres tests réalisés :**  
Tests PHP de jeton à usage unique, validation d'adresse, conservation de
l'ancienne adresse pendant un changement, confirmation avant remplacement,
hachage du mot de passe, journalisation de changement de rôle, protection contre
la rétrogradation du dernier administrateur, création et historique des statuts
de commande, absence de mots de passe et de jetons dans les événements
d'audit. Le test de migration confirme que les comptes existants reçoivent les
colonnes nécessaires et restent vérifiés après mise à niveau. Les essais HTTP
locaux couvrent l'inscription, la vérification, le changement d'adresse, la
réinitialisation, la réponse identique pour une adresse connue ou inconnue,
l'accès refusé aux non-administrateurs et la transition administrateur avec
historique. Vérifications PHP `-l`, compilation Twig et `git diff --check`
réussies. Les deux membres doivent encore rejouer les scénarios ensemble et
documenter leur démonstration.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible (les modifications de cette partie ne sont pas encore commitées)
- [x] `README` à jour (installation, lancement, compte de démonstration, envoi d'e-mails simulé)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentées en démonstration par les deux membres

**Adresse du dernier commit :**  
https://github.com/fitiarakotoarison38/Taxi_Brousse/commit/eea4a0fdef10b3c9bd2b67b8badab0fd393e6aa2  
Il s'agit du dernier commit déjà présent dans l'historique observé; les
modifications de la partie 1 restent locales et ne sont pas incluses dans ce
commit.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur,
explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étapes 1 à 4 | Copilot dans VS Code | Implémenter les jetons de compte, la vérification e-mail, la réinitialisation, l'audit et l'historique des statuts | Tests PHP isolés, test de migration SQLite, parcours HTTP locaux, lint PHP, compilation Twig et `git diff --check` | Choix métier confirmés par le binôme; envoi réel remplacé par une boîte simulée privée; transitions limitées à l'administrateur; les deux membres doivent relire et expliquer le code |
| Documentation | Copilot dans VS Code | Remplir et répartir le suivi niveau 3 entre les deux membres | Comparaison avec le code et les résultats des tests | Les fonctions non démontrées en personne sont explicitement indiquées comme à rejouer ou à présenter |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**  
Une première vérification du test de migration tentait de supprimer le fichier
SQLite alors que la connexion était encore ouverte sous Windows. Le test a
signalé l'échec; il a été corrigé pour exécuter la migration dans un processus
enfant puis supprimer la base temporaire après sa fermeture.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Non chronométrée | Flux de réinitialisation/vérification, profil avec confirmation du nouvel e-mail, journal d'audit, changements de rôle administrateur, historique des statuts, migrations, tests isolés et contrôles HTTP locaux | Rejouer les scénarios à deux, relire et expliquer chaque modification, présenter les fonctions et créer le commit de rendu | Aucun blocage technique identifié; configuration SMTP réelle hors périmètre, simulation locale utilisée |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004059) | Responsable proposé de la relecture et de la présentation des flux de compte : récupération du mot de passe, vérification et changement d'adresse e-mail, jetons, limites de demandes et tests correspondants. |
| Membre 2 (ETU004143) | Responsable proposé de la relecture et de la présentation de l'audit, de l'administration du journal, des rôles et de l'historique/transition de statut des commandes. |

**Travail commun :** schéma et migrations, tests HTTP et de régression, revue
de l'absence de secrets dans les journaux, mise à jour du README et
préparation de la démonstration. Chaque membre doit comprendre et pouvoir
expliquer le code généré avant de le rendre.

---

## Bilan de la partie 1

**Points réussis :**  
Les demandes de réinitialisation et de vérification utilisent des jetons
aléatoires stockés hachés, limités dans le temps et consommés une seule fois.
Les réponses de demande ne révèlent pas si un compte existe et les demandes
sont limitées par adresse et par période. L'accès métier attend la vérification
de l'adresse. Les actions sensibles et les changements de statut disposent
d'une traçabilité consultable par un administrateur.

**Difficultés principales :**  
Migrer les comptes existants sans les bloquer, conserver l'ancienne adresse
jusqu'à confirmation de la nouvelle, assurer une consommation de jeton atomique
et tester les règles d'accès avec des sessions et des rôles différents. L'envoi
d'e-mail reste simulé et doit être remplacé par une solution configurée avant
un déploiement réel.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :**  
Un lien de sécurité doit être imprévisible, expirant et utilisable une seule
fois. La base conserve son empreinte plutôt que le lien brut. Le serveur
recontrôle le rôle à chaque action sensible; cacher un bouton dans une page ne
remplace pas l'autorisation côté serveur.

**Points à reprendre avec l'enseignant :**  
Valider la durée des jetons et le plafond de demandes; confirmer la politique
d'accès des comptes non vérifiés et le mode de vérification des anciens
comptes; décider la durée de conservation des journaux, l'éventuel masquage
d'adresses e-mail, la configuration d'envoi réel et les transitions de statut
attendues pour le projet.
