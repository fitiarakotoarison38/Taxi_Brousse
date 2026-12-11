# Suivi d'avancement du binôme : niveau 2

> Fichier de suivi établi à partir de l'état du dépôt au 11/12/2026.
> Les points marqués « à confirmer » ne sont pas attribués ou testés sans preuve.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | RAKOTOARIOSON Mino Fitia Sylvanoh (fitiarakotoarsion38) |
| ETU 1 (numéro étudiant du membre 1) | ETU004059 |
| Membre 2 (user git) | RAZAFINDRAKOTO Aristide (raza3182) |
| ETU 2 (numéro étudiant du membre 2) | ETU004143 |
| Contexte choisi (gargote, papeterie, autre) | Taxi Brousse |
| Nom du projet | Taxi Brousse |
| Adresse du dépôt Git | https://github.com/fitiarakotoarison38/Taxi_Brousse |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :**
L'accès à l'application est protégé par une session et l'administration est
réservée au rôle administrateur. Les droits détaillés de chaque rôle sur les
clients, lignes, trajets et commandes restent toutefois à définir et à tester.
Le profil et le changement de mot de passe ne sont pas présents dans le périmètre
actuel du binôme B.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories (adaptés en lignes et trajets) | Terminé, adaptation métier | À confirmer |
| 2 | Commandes et lignes de commande (adaptées en commandes et réservations) | En cours, règles métier spécifiques restantes | À confirmer |
| 3 | Tri, recherche et filtres | En cours, déclenchement différé et filtres à compléter | À confirmer |
| 4 | Formulaires complets | En cours, tests manuels HTTP à réaliser | 11/12/2026 (implémentation) |
| 5 | Suppression logique et suppression définitive | En cours, corbeille réversible des commandes seulement | À confirmer |
| 6 | Tableau de bord | En cours, indicateurs sans période ni graphique | À confirmer |
| 7 | Profil et paramètres | À faire, hors périmètre du binôme B | — |
| 8 | Navigation et retours à l'utilisateur | En cours | À confirmer |
| 9 | Design finalisé | En cours, vérifications visuelles et contraste à faire | À confirmer |
| 10 | Jalon final et démonstration | À faire | — |

**Adaptation du modèle métier :** le cahier des charges générique de boutique
est adapté au transport. `Category` correspond à une ligne, `Product` à un
trajet, `Order` à une commande et `OrderLine` à une réservation de place.
Une commande porte sur un seul trajet et peut contenir plusieurs réservations.
Le paiement et le calcul des revenus ne sont pas définis dans le périmètre
actuel.

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma (`lignes` et `trajets`) | [x] | À confirmer | Binôme B, attribution individuelle à confirmer |
| Liste des produits avec leur catégorie (trajets avec leur ligne) | [x] | À confirmer | Binôme B, attribution individuelle à confirmer |
| Détail d'un produit (détail d'un trajet) | [x] | À confirmer | Binôme B, attribution individuelle à confirmer |
| Création et modification d'un produit (trajet, véhicule, chauffeur, date et statut) | [x] | À confirmer | Binôme B, attribution individuelle à confirmer |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [ ] | — | À définir |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**
Une ligne relie deux gares distinctes. Un trajet référence une ligne, un véhicule
et un chauffeur par clés étrangères. La capacité est portée par le véhicule;
les réservations utilisent un numéro de place positif et un index unique empêche
qu'une place active d'un trajet soit réservée deux fois. Les champs prix et
stock ne sont pas repris : le projet ne gère pas encore la tarification ni les
paiements.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma (`commandes` et `reservations`) | [x] | À confirmer | Binôme B, attribution individuelle à confirmer |
| Création d'une commande avec plusieurs lignes (places) | [x] | À confirmer | Binôme B, attribution individuelle à confirmer |
| Prix unitaire copié dans la ligne (`unit_price`) | [ ] | — | Non applicable, tarification non définie |
| Total de la commande recalculé à chaque modification des lignes | [ ] | — | Non applicable, tarification non définie |
| Statuts et changements de statut | [ ] | À confirmer | Les statuts existants sont `en_attente`, `confirmee` et `annulee`; les statuts du sujet ne sont pas repris tels quels |
| Liste et détail d'une commande avec le client et les lignes | [x] | À confirmer | Binôme B, attribution individuelle à confirmer |
| Un utilisateur ne modifie que ses propres commandes | [ ] | — | Non implémenté : les commandes ne sont pas rattachées à un compte utilisateur |
| Annulation d'une commande par le gestionnaire | [ ] | — | L'annulation existe, mais le droit spécifique du gestionnaire n'est pas appliqué |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**
Le total n'est pas calculé dans la version actuelle : aucun prix de trajet ou de
place n'est défini.
Il n'y a donc pas de champ `unit_price` copié dans les réservations.
Cette partie devra être décidée si la tarification et les paiements entrent dans
le périmètre du projet.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**
Test non réalisé. Le modèle actuel gère des commandes pour le personnel connecté,
mais ne lie pas une commande à l'identifiant d'un compte utilisateur; la règle
« chacun ne voit que ses commandes » n'est donc pas appliquée.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | À confirmer | Binôme B, attribution individuelle à confirmer |
| Recherche textuelle avec délai de déclenchement | [ ] | — | Recherche présente; délai différé non implémenté |
| Filtres (statut, date, catégorie) | [ ] | — | Filtres disponibles selon la liste; les filtres par date et catégorie restent à compléter |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | À confirmer | Binôme B, attribution individuelle à confirmer |
| Message clair quand aucun résultat ne correspond | [x] | À confirmer | Binôme B, attribution individuelle à confirmer |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**
Le formulaire GET transmet la recherche, le filtre, le tri, le sens et la page
dans l'adresse.
Le contrôleur normalise et valide ces options avant de les transmettre au modèle.
Le modèle construit les conditions SQL et ne charge que la page demandée avec
`LIMIT` et `OFFSET`.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :**
Test de charge non réalisé; le nombre de lignes et le temps mesuré restent à
renseigner.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné pour les formulaires du binôme B
- [x] Saisie conservée après une erreur de validation
- [x] Protection contre le double envoi côté interface (bouton désactivé au premier envoi)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation des formulaires du binôme B listées ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Ligne | Les quatre champs de gare/ville sont obligatoires; les gares de départ et d'arrivée ne peuvent pas être identiques | Erreur générale et erreur associée au champ concerné |
| Trajet | Ligne, véhicule et chauffeur existants; date valide; statut autorisé | Erreur générale et erreur sous le champ concerné |
| Commande | Acheteur existant; trajet planifié; une ou plusieurs places positives, uniques et disponibles; passager valide pour chaque place; capacité du véhicule respectée | Erreur générale et erreur sous l'acheteur, le trajet ou la place concernée |

**Vérifications effectuées :** `php -l` sur les trois contrôleurs concernés,
compilation et rendu des trois modèles Twig avec des erreurs de test, et
`git diff --check`. Un test HTTP complet du parcours avec une session et une
base de données reste à faire.

---

## Étape 5 : Suppression logique et suppression définitive

- [ ] Champ `deleted_at` présent sur les entités concernées (les commandes utilisent `supprimee_le`)
- [x] La mise en corbeille d'une commande remplit `supprimee_le` au lieu d'effacer la ligne
- [x] Les listes normales de commandes ignorent les commandes mises en corbeille
- [ ] Suppression définitive réservée à l'administrateur (aucune suppression définitive des commandes n'est prévue)
- [x] Règle appliquée aux données liées et documentée pour la corbeille des commandes

**Règle choisie pour les données liées et justification :**
La commande et ses réservations sont conservées. La mise en corbeille conserve
les statuts précédents et libère les places; la restauration réactive les places
seulement si elles sont encore disponibles. Les clés étrangères empêchent les
effacements dangereux de données référencées. Cette règle est documentée dans
le `README.md`; elle ne constitue pas une suppression logique généralisée à
toutes les entités.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [ ] | — | Le tableau compte les commandes par statut, sans filtre « aujourd'hui » |
| Chiffre d'affaires | [ ] | — | Paiements et revenus hors périmètre actuel |
| Commandes en attente | [x] | À confirmer | Binôme B, attribution individuelle à confirmer |
| Choix de la période | [ ] | — | Non implémenté |
| Graphique d'évolution adapté à la donnée | [ ] | — | Non implémenté |
| Totaux identiques à ceux des listes | [ ] | — | Cohérence à tester manuellement |

**Type de graphique choisi et justification :**
Aucun graphique n'est présent. Pour une évolution du nombre de commandes ou des
départs, un graphique en courbes par jour serait envisageable, après définition
de la période et validation des indicateurs par le binôme.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT
    (
        SELECT COUNT(*)
        FROM trajets
        WHERE statut = 'planifie' AND date_depart >= :date_trajets
    ) AS trajets_a_venir,
    (
        SELECT COALESCE(SUM(vehicules.capacite), 0)
        FROM trajets
        INNER JOIN vehicules ON vehicules.id = trajets.vehicule_id
        WHERE trajets.statut = 'planifie' AND trajets.date_depart >= :date_capacite
    ) AS capacite_totale,
    (
        SELECT COUNT(*)
        FROM reservations
        INNER JOIN trajets ON trajets.id = reservations.trajet_id
        WHERE trajets.statut = 'planifie'
            AND trajets.date_depart >= :date_places
            AND reservations.statut <> 'annulee'
    ) AS places_reservees,
    (
        SELECT COUNT(*)
        FROM commandes
        WHERE statut = 'en_attente' AND supprimee_le IS NULL
    ) AS commandes_en_attente,
    (
        SELECT COUNT(*)
        FROM commandes
        WHERE statut = 'confirmee' AND supprimee_le IS NULL
    ) AS commandes_confirmees,
    (
        SELECT COUNT(*)
        FROM commandes
        WHERE statut = 'annulee' AND supprimee_le IS NULL
    ) AS commandes_annulees;
```

---

## Étape 7 : Profil et paramètres

- [ ] Modification du nom et de l'e-mail
- [ ] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans le formulaire d'inscription
- [ ] Aucun champ « rôle » accepté dans une requête de profil (profil non implémenté)
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :**
Le rôle n'est pas proposé dans le formulaire d'inscription et le serveur crée
les nouveaux comptes avec le rôle `utilisateur`. Le formulaire de profil n'étant
pas implémenté, le test de modification du rôle depuis le profil reste à faire.
Cette étape est hors périmètre du binôme B pour le moment.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane complet sur les écrans de détail et de formulaire
- [x] Les filtres et paramètres de liste sont conservés dans l'adresse et lors de la pagination
- [ ] Retour arrière et rafraîchissement testés sans perte de contexte sur tous les écrans
- [x] Messages de succès et d'erreur présents sur les principaux parcours du binôme B
- [x] Retour visuel après une soumission (bouton désactivé et libellé d'envoi)
- [x] État « liste vide » présent sur les listes concernées
- [ ] Absence de trace technique vérifiée sur tous les scénarios d'erreur
- [x] Les messages d'erreur contiennent du texte et ne reposent pas seulement sur la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :**
Les tests manuels de navigation arrière et de rafraîchissement restent à
effectuer sur les listes, formulaires, détails, historique et corbeille.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page présente dans `docs/maquettes.md`
- [x] Composants communs pour les boutons, champs, tableaux et messages
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : non mesurée)
- [x] Règles CSS responsive présentes pour l'affichage sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**
Aucun retour d'une personne extérieure n'est consigné. Une vérification visuelle
sur téléphone reste à faire. La palette indiquée dans `docs/maquettes.md` diffère
de certaines couleurs du layout; il faut harmoniser la charte et l'interface
avant de considérer le design finalisé.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible (des modifications locales ne sont pas encore commitées)
- [x] `README` expliquant l'installation, le lancement et le compte de démonstration
- [x] `schema.sql` et `seed.sql` présents dans le dépôt
- [x] Maquettes et charte présentes dans `docs/maquettes.md`
- [ ] Note de recherche complète avec sources externes vérifiées

**Scénario de démonstration à réaliser avant le jalon :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux places pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Mettre une commande à la corbeille, puis vérifier le comportement de ses réservations
- [ ] Consulter le tableau de bord et vérifier la cohérence des indicateurs avec les listes
- [ ] Vérifier le changement de mot de passe avec l'ancien mot de passe (fonctionnalité à développer)

**Adresse du dernier commit observé :**
https://github.com/fitiarakotoarison38/Taxi_Brousse/commit/7cd184a99f61ab6152d110fa65b4c667e126b34d
Ce commit est le dernier présent dans l'historique au moment de la rédaction;
les modifications locales non commitées ne figurent pas dans cette adresse.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur,
explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 4 | Copilot dans VS Code | Associer les erreurs de validation aux champs des formulaires lignes, trajets et commandes, et éviter les doubles soumissions | `php -l`, compilation et rendu des modèles Twig, `git diff --check`; tests HTTP manuels restant à faire | Erreurs par champ avec attributs ARIA, saisies conservées, bouton désactivé à l'envoi et réactivé au retour navigateur |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**
Aucun exemple précis n'a été consigné dans ce suivi. Les deux membres doivent
compléter cette réponse après avoir relu et testé le code généré.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**
La validation faite dans le navigateur aide l'utilisateur, mais ne remplace pas
la validation côté serveur : une requête HTTP peut être envoyée sans utiliser le
formulaire visuel. Le serveur vérifie donc les valeurs, renvoie les saisies avec
les erreurs si elles sont invalides, et le bouton désactivé côté navigateur ne
sert qu'à réduire les doubles clics.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Non chronométrée | Erreurs par champ pour les formulaires B et prévention du double envoi; contrôles PHP, Twig et diff réussis | Tests HTTP et parcours manuels, puis mise à jour des cases selon leurs résultats | Aucun blocage technique identifié; attribution des tâches et essais manuels à confirmer |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Binôme B : lignes, trajets et commandes; contribution individuelle exacte à confirmer avec le binôme |
| Membre 2 (ETU 2) | Binôme B : lignes, trajets et commandes; contribution individuelle exacte à confirmer avec le binôme |

La partie du binôme A (comptes, droits détaillés, clients et profil) est prise en
charge par une autre personne selon la répartition communiquée. Les attributions
par fichier et les tests réalisés par chaque membre restent à renseigner par le
binôme.

---

## Bilan du binôme

**Points réussis :**
Le modèle métier distingue l'acheteur des passagers et permet plusieurs places
sur un même trajet. Les lignes, trajets, commandes, listes filtrables et
paginations, tableau de bord, historique et corbeille réversible sont présents.
Les formulaires B valident les données côté serveur et affichent maintenant des
erreurs associées aux champs.

**Difficultés principales du projet :**
Adapter les concepts génériques de produits et commandes au transport, garantir
la disponibilité des places pendant les modifications et restaurations, et
séparer la validation serveur des retours visuels. Les règles de droits par rôle
et la tarification restent à clarifier.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :**
Une route associe une URL et une méthode HTTP à un contrôleur. Les formulaires
transmettent leurs données au serveur, qui les valide avant d'appeler le modèle.
Le modèle utilise PDO et SQLite; les clés étrangères, contraintes et requêtes
paramétrées protègent la cohérence des données.

**Points à reprendre avec l'enseignant :**
Confirmer les rôles et leurs droits sur les commandes; décider si les commandes
doivent appartenir à un compte; confirmer si les paiements, prix et revenus sont
hors périmètre; préciser si la corbeille réversible suffit ou si une suppression
définitive administrateur est demandée; valider les attentes sur la période et
les graphiques du tableau de bord.
