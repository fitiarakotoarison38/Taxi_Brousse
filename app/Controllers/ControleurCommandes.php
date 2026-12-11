<?php

namespace App\Controllers;

use App\Models\ModeleCommande;
use App\Support\Authorization;
use App\Support\OptionsListe;
use DomainException;

class ControleurCommandes
{
    private ModeleCommande $modele;

    public function __construct()
    {
        $this->modele = new ModeleCommande();
    }

    public function liste(): void
    {
        $this->afficherListe();
    }

    public function historique(): void
    {
        $this->afficherListe(true);
    }

    public function corbeille(): void
    {
        $this->afficherListe(false, true);
    }

    private function afficherListe(bool $historique = false, bool $corbeille = false): void
    {
        $filtresAutorises = $historique || $corbeille
            ? []
            :             ['en_attente', 'confirmee', 'annulee', 'retard'];
        $options = OptionsListe::normaliser(
            \Flight::request()->query->getData(),
            ['date', 'depart', 'acheteur', 'statut', 'places'],
            $filtresAutorises,
            'date',
            'desc'
        );
        if ($historique) {
            $options['filtre'] = 'annulee';
        }
        $chemin = $corbeille
            ? '/commandes/corbeille'
            : ($historique ? '/commandes/historique' : '/commandes');
        $pagination = OptionsListe::creerPagination(
            $options,
            $this->modele->compterTous($options, $corbeille),
            $chemin
        );
        $commandes = $this->modele->obtenirTous(
            $options,
            $pagination['limite'],
            $pagination['decalage'],
            $corbeille
        );

        if ($corbeille) {
            \Flight::render('commandes/corbeille.twig', [
                'title' => 'Corbeille des commandes — Taxi Brousse',
                'commandes' => $commandes,
                'options' => $options,
                'pagination' => $pagination,
                'jeton_csrf' => $this->obtenirJetonCsrf(),
                'flash' => $this->prendreMessageFlash(),
            ]);
            return;
        }

        \Flight::render('commandes/index.twig', [
            'title' => $historique
                ? 'Historique des commandes — Taxi Brousse'
                : 'Commandes — Taxi Brousse',
            'options' => $options,
            'commandes' => $commandes,
            'historique' => $historique,
            'pagination' => $pagination,
            'flash' => $this->prendreMessageFlash(),
        ]);
    }

    public function nouveau(): void
    {
        $this->afficherFormulaire(
            ['acheteur_id' => '', 'trajet_id' => ''],
            [['numero_place' => '', 'passager_id' => '']],
            [],
            '/commandes/nouveau',
            'Créer une commande'
        );
    }

    public function creer(): void
    {
        $this->verifierJetonCsrf();
        [$donnees, $places, $erreurs, $erreursChamps] = $this->lireFormulaire(true);

        if ($erreurs !== []) {
            \Flight::response()->status(422);
            $this->afficherFormulaire(
                $donnees,
                $places,
                $erreurs,
                '/commandes/nouveau',
                'Créer une commande',
                $erreursChamps
            );
            return;
        }

        try {
            $idempotencyKey = is_string(\Flight::request()->data->idempotency_key ?? null)
                ? trim((string) \Flight::request()->data->idempotency_key)
                : null;
            $id = $this->modele->creer(
                $donnees['acheteur_id'],
                $donnees['trajet_id'],
                $places,
                (int) $_SESSION['user']['id'],
                $idempotencyKey
            );
        } catch (DomainException $erreur) {
            \Flight::response()->status(422);
            $this->afficherFormulaire(
                $donnees,
                $places,
                [$erreur->getMessage()],
                '/commandes/nouveau',
                'Créer une commande'
            );
            return;
        }

        $this->definirMessageFlash('succes', 'La commande a été créée.');
        \Flight::redirect('/commandes/' . $id);
    }

    public function detail(string $id): void
    {
        $commande = $this->trouverCommande($id);
        if ($commande === null) {
            return;
        }

        \Flight::render('commandes/detail.twig', [
            'title' => 'Commande n°' . $commande['id'] . ' — Taxi Brousse',
            'commande' => $commande,
            'places' => $this->modele->obtenirPlaces($commande['id']),
            'historiqueStatuts' => $this->modele->obtenirHistoriqueStatuts($commande['id']),
            'jeton_csrf' => $this->obtenirJetonCsrf(),
            'flash' => $this->prendreMessageFlash(),
        ]);
    }

    public function formulaireModification(string $id): void
    {
        $commande = $this->trouverCommande($id);
        if ($commande === null) {
            return;
        }
        if ($commande['statut'] === 'annulee') {
            $this->definirMessageFlash('erreur', 'Une commande annulée ne peut plus être modifiée.');
            \Flight::redirect('/commandes/' . $commande['id']);
            return;
        }

        $places = array_values(array_map(
            static function (array $place): array {
                return [
                    'numero_place' => (int) $place['numero_place'],
                    'passager_id' => (int) $place['passager_id'],
                ];
            },
            array_filter(
                $this->modele->obtenirPlaces($commande['id']),
                static function (array $place): bool {
                    return $place['statut'] !== 'annulee';
                }
            )
        ));
        if ($places === []) {
            $places = [['numero_place' => '', 'passager_id' => '']];
        }

        $this->afficherFormulaire(
            $commande,
            $places,
            [],
            '/commandes/' . $commande['id'] . '/modifier',
            'Modifier une commande'
        );
    }

    public function modifier(string $id): void
    {
        $this->verifierJetonCsrf();
        $commande = $this->trouverCommande($id);
        if ($commande === null) {
            return;
        }

        [$donnees, $places, $erreurs, $erreursChamps] = $this->lireFormulaire(false);
        if ($erreurs !== []) {
            \Flight::response()->status(422);
            $this->afficherFormulaire(
                $commande,
                $places,
                $erreurs,
                '/commandes/' . $commande['id'] . '/modifier',
                'Modifier une commande',
                $erreursChamps
            );
            return;
        }

        try {
            $this->modele->modifier(
                $commande['id'],
                $donnees['acheteur_id'],
                $places
            );
        } catch (DomainException $erreur) {
            \Flight::response()->status(422);
            $this->afficherFormulaire(
                $commande,
                $places,
                [$erreur->getMessage()],
                '/commandes/' . $commande['id'] . '/modifier',
                'Modifier une commande'
            );
            return;
        }

        $this->definirMessageFlash('succes', 'La commande a été modifiée.');
        \Flight::redirect('/commandes/' . $commande['id']);
    }

    public function annuler(string $id): void
    {
        $user = Authorization::requireRole('administrateur');
        $this->verifierJetonCsrf();
        $commande = $this->trouverCommande($id);
        if ($commande === null) {
            return;
        }

        try {
            $this->modele->annuler($commande['id'], (int) $user['id']);
        } catch (DomainException $erreur) {
            $this->definirMessageFlash('erreur', $erreur->getMessage());
            \Flight::redirect('/commandes/' . $commande['id']);
            return;
        }

        $this->definirMessageFlash('succes', 'La commande a été annulée.');
        \Flight::redirect('/commandes/' . $commande['id']);
    }

    public function confirmer(string $id): void
    {
        $user = Authorization::requireRole('administrateur');
        $this->verifierJetonCsrf();
        $commande = $this->trouverCommande($id);
        if ($commande === null) {
            return;
        }

        try {
            $this->modele->confirmer($commande['id'], (int) $user['id']);
        } catch (DomainException $erreur) {
            $this->definirMessageFlash('erreur', $erreur->getMessage());
            \Flight::redirect('/commandes/' . $commande['id']);
            return;
        }

        $this->definirMessageFlash('succes', 'La commande a été confirmée.');
        \Flight::redirect('/commandes/' . $commande['id']);
    }

    public function mettreEnCorbeille(string $id): void
    {
        $user = Authorization::requireRole('administrateur');
        $this->verifierJetonCsrf();
        $commande = $this->trouverCommande($id);
        if ($commande === null) {
            return;
        }

        try {
            $this->modele->mettreEnCorbeille($commande['id'], (int) $user['id']);
        } catch (DomainException $erreur) {
            $this->definirMessageFlash('erreur', $erreur->getMessage());
            \Flight::redirect('/commandes/' . $commande['id']);
            return;
        }

        $this->definirMessageFlash('succes', 'La commande a été déplacée dans la corbeille.');
        \Flight::redirect('/commandes/corbeille');
    }

    public function restaurer(string $id): void
    {
        $user = Authorization::requireRole('administrateur');
        $this->verifierJetonCsrf();
        $commande = $this->trouverCommande($id);
        if ($commande === null) {
            return;
        }

        try {
            $this->modele->restaurer($commande['id'], (int) $user['id']);
        } catch (DomainException $erreur) {
            $this->definirMessageFlash('erreur', $erreur->getMessage());
            \Flight::redirect('/commandes/' . $commande['id']);
            return;
        }

        $this->definirMessageFlash('succes', 'La commande a été restaurée.');
        \Flight::redirect('/commandes/' . $commande['id']);
    }

    public function supprimerDefinitivement(string $id): void
    {
        $user = Authorization::requireRole('administrateur');
        $this->verifierJetonCsrf();
        $commande = $this->trouverCommande($id);
        if ($commande === null) {
            return;
        }

        try {
            $this->modele->supprimerDefinitivement($commande['id'], (int) $user['id']);
        } catch (DomainException $erreur) {
            $this->definirMessageFlash('erreur', $erreur->getMessage());
            \Flight::redirect('/commandes/corbeille');
            return;
        }

        $this->definirMessageFlash('succes', 'La commande a été supprimée définitivement.');
        \Flight::redirect('/commandes/corbeille');
    }

    private function afficherFormulaire(
        array $commande,
        array $places,
        array $erreurs,
        string $action,
        string $titre,
        array $erreursChamps = []
    ): void {
        \Flight::render('commandes/formulaire.twig', [
            'title' => $titre . ' — Taxi Brousse',
            'commande' => $commande,
            'places' => $places,
            'erreurs' => $erreurs,
            'action' => $action,
            'titre' => $titre,
            'references' => $this->modele->obtenirReferences(),
            'jeton_csrf' => $this->obtenirJetonCsrf(),
            'erreurs_champs' => $erreursChamps,
        ]);
    }

    private function lireFormulaire(bool $avecTrajet): array
    {
        $saisie = \Flight::request()->data;
        $references = $this->modele->obtenirReferences();
        $erreurs = [];
        $erreursChamps = [];

        $acheteurId = filter_var(
            $saisie['acheteur_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $idsPassagers = array_map('intval', array_column($references['passagers'], 'id'));
        if ($acheteurId === false || !in_array($acheteurId, $idsPassagers, true)) {
            $acheteurId = '';
            $message = 'Sélectionnez un acheteur valide.';
            $erreurs[] = $message;
            $erreursChamps['acheteur_id'][] = $message;
        }

        $trajetId = '';
        if ($avecTrajet) {
            $trajetId = filter_var(
                $saisie['trajet_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            $idsTrajets = array_map('intval', array_column($references['trajets'], 'id'));
            if ($trajetId === false || !in_array($trajetId, $idsTrajets, true)) {
                $trajetId = '';
                $message = 'Sélectionnez un trajet planifié valide.';
                $erreurs[] = $message;
                $erreursChamps['trajet_id'][] = $message;
            }
        }

        $placesSaisies = $saisie['places'] ?? null;
        $places = [];
        $numeros = [];
        if (!is_array($placesSaisies)) {
            $erreurs[] = 'Ajoutez au moins une place à la commande.';
        } else {
            foreach ($placesSaisies as $placeSaisie) {
                $indexFormulaire = count($places);
                if (!is_array($placeSaisie)) {
                    $erreurs[] = 'Une place saisie est invalide.';
                    $places[] = ['numero_place' => '', 'passager_id' => ''];
                    continue;
                }

                $numeroSaisi = $placeSaisie['numero_place'] ?? '';
                $passagerSaisi = $placeSaisie['passager_id'] ?? '';
                $numero = filter_var(
                    $numeroSaisi,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );
                $passagerId = filter_var(
                    $passagerSaisi,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );
                $placeFormulaire = [
                    'numero_place' => is_string($numeroSaisi) || is_int($numeroSaisi)
                        ? $numeroSaisi
                        : '',
                    'passager_id' => $passagerId !== false
                        ? $passagerId
                        : (is_string($passagerSaisi) || is_int($passagerSaisi) ? $passagerSaisi : ''),
                ];
                if ($numero === false) {
                    $message = 'Chaque place doit avoir un numéro entier positif.';
                    $erreurs[] = $message;
                    $erreursChamps['places'][$indexFormulaire]['numero_place'][] = $message;
                    $places[] = $placeFormulaire;
                    continue;
                }
                if ($passagerId === false || !in_array($passagerId, $idsPassagers, true)) {
                    $message = 'Sélectionnez un passager valide pour chaque place.';
                    $erreurs[] = $message;
                    $erreursChamps['places'][$indexFormulaire]['passager_id'][] = $message;
                    $placeFormulaire['numero_place'] = $numero;
                    $places[] = $placeFormulaire;
                    continue;
                }
                if (isset($numeros[$numero])) {
                    $message = 'Le numéro de place ' . $numero . ' est saisi plusieurs fois.';
                    $erreurs[] = $message;
                    $erreursChamps['places'][$indexFormulaire]['numero_place'][] = $message;
                    $placeFormulaire['numero_place'] = $numero;
                    $places[] = $placeFormulaire;
                    continue;
                }

                $numeros[$numero] = true;
                $placeFormulaire['numero_place'] = $numero;
                $placeFormulaire['passager_id'] = $passagerId;
                $places[] = $placeFormulaire;
            }
        }
        if ($places === [] && $erreurs === []) {
            $erreurs[] = 'Ajoutez au moins une place à la commande.';
        }

        return [
            ['acheteur_id' => $acheteurId, 'trajet_id' => $trajetId],
            $places,
            $erreurs,
            $erreursChamps,
        ];
    }

    private function trouverCommande(string $id): ?array
    {
        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $commande = $identifiant === false ? null : $this->modele->obtenirParId($identifiant);

        if ($commande === null) {
            \Flight::notFound();
        }

        return $commande;
    }

    private function obtenirJetonCsrf(): string
    {
        if (!isset($_SESSION['jeton_csrf_commandes'])) {
            $_SESSION['jeton_csrf_commandes'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['jeton_csrf_commandes'];
    }

    private function verifierJetonCsrf(): void
    {
        $jetonRecu = \Flight::request()->data['_jeton_csrf'] ?? null;
        $jetonAttendu = $_SESSION['jeton_csrf_commandes'] ?? null;

        if (!is_string($jetonRecu)
            || !is_string($jetonAttendu)
            || !hash_equals($jetonAttendu, $jetonRecu)
        ) {
            \Flight::halt(403, 'Le formulaire a expiré. Veuillez réessayer.');
        }
    }

    private function definirMessageFlash(string $type, string $message): void
    {
        $_SESSION['message_flash_commandes'] = ['type' => $type, 'message' => $message];
    }

    private function prendreMessageFlash(): ?array
    {
        $flash = $_SESSION['message_flash_commandes'] ?? null;
        unset($_SESSION['message_flash_commandes']);

        if (!is_array($flash)
            || !isset($flash['type'], $flash['message'])
            || !is_string($flash['type'])
            || !is_string($flash['message'])
        ) {
            return null;
        }

        return $flash;
    }
}
