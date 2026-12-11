# Maquettes — Taxi Brousse

## Charte retenue

- Couleur principale : bleu nuit `#0C4A6E` ; elle évoque la fiabilité et garde
  un contraste lisible avec le texte blanc.
- Couleur d'action : bleu `#075985`. Les succès sont verts et les erreurs rouges,
  mais toujours accompagnés d'un texte explicite.
- Police : police système ; chargement rapide et bonne lecture sur téléphone.
- Composants : une barre de navigation, des cartes, des champs homogènes, un
  bouton principal et des alertes textuelles.

## Écrans principaux

### Accueil

```text
+-------------------------------------------------------+
| Taxi Brousse                    Connexion Inscription |
+-------------------------------------------------------+
|  Gestion Taxi Brousse                                 |
|  Gérez les passagers et les réservations...            |
|  [ Se connecter ]                                     |
+-------------------------------------------------------+
```

### Connexion et inscription

```text
+----------------------+
| Connexion            |
| E-mail     [_______] |
| Mot de passe [_____] |
| [ Se connecter ]     |
| Pas encore de compte ? Inscrivez-vous                  |
+----------------------+
```

### Liste des passagers

```text
+-------------------------------------------------------+
| Passagers                                             |
| Nom                         | Téléphone               |
| Rakoto Jean                 | 034 00 000 00           |
| Rasoa Marie                 | 032 00 000 00           |
+-------------------------------------------------------+
```

Si aucun passager n'est présent, le tableau est remplacé par le message :
« Aucun passager enregistré. Ajoutez un premier client pour pouvoir enregistrer
une réservation. »

## Retours visuels prévus

- Une action réussie affiche une alerte verte avec une phrase claire.
- Une authentification refusée ou un formulaire invalide affiche une alerte rouge.
- Après une connexion, la barre de navigation montre le nom et le rôle du compte.
- Le rendu utilise une grille fluide, des marges réduites sur petits écrans et la
  balise `viewport` pour rester utilisable sur téléphone.
