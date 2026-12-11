<?php

namespace App\Controllers;

use App\Database\Database;
use App\Models\AuditLogModel;
use App\Models\ModeleTrajet;
use App\Support\OptionsListe;
use DateTimeImmutable;

class ControleurTrajets
{
    private const STATUTS = ['planifie', 'en_cours', 'termine', 'annule'];

    private ModeleTrajet $modele;

    public function __construct()
    {
        $this->modele = new ModeleTrajet();
    }

    public function liste(): void
    {
        $options = OptionsListe::normaliser(
            \Flight::request()->query->getData(),
            ['date', 'depart', 'arrivee', 'vehicule', 'statut'],
            ['planifie', 'en_cours', 'termine', 'annule', 'places_faibles'],
            'date'
        );
        $pagination = OptionsListe::creerPagination(
            $options,
            $this->modele->compterTous($options),
            '/trajets'
        );

        \Flight::render('trajets/index.twig', [
            'title' => 'Trajets — Taxi Brousse',
            'trajets' => $this->modele->obtenirTous(
                $options,
                $pagination['limite'],
                $pagination['decalage']
            ),
            'options' => $options,
            'pagination' => $pagination,
            'flash' => $this->prendreMessageFlash(),
        ]);
    }

    public function nouveau(): void
    {
        $this->afficherFormulaire(
            [
                'ligne_id' => '',
                'vehicule_id' => '',
                'chauffeur_id' => '',
                'date_depart' => '',
                'statut' => 'planifie',
            ],
            [],
            '/trajets/nouveau',
            'Ajouter un trajet'
        );
    }

    public function creer(): void
    {
        $this->verifierJetonCsrf();
        [$donnees, $erreurs, $dateDepart, $erreursChamps] = $this->lireFormulaire();

        if ($erreurs !== []) {
            \Flight::response()->status(422);
            $this->afficherFormulaire(
                $donnees,
                $erreurs,
                '/trajets/nouveau',
                'Ajouter un trajet',
                $erreursChamps
            );
            return;
        }

        $id = $this->modele->creer(
            $donnees['ligne_id'],
            $donnees['vehicule_id'],
            $donnees['chauffeur_id'],
            $dateDepart,
            $donnees['statut']
        );
        $this->definirMessageFlash('succes', 'Le trajet a été créé.');
        \Flight::redirect('/trajets/' . $id);
    }

    public function detail(string $id): void
    {
        $trajet = $this->trouverTrajet($id);
        if ($trajet === null) {
            return;
        }

        \Flight::render('trajets/detail.twig', [
            'title' => 'Trajet — Taxi Brousse',
            'trajet' => $trajet,
            'jeton_csrf' => $this->obtenirJetonCsrf(),
            'flash' => $this->prendreMessageFlash(),
        ]);
    }

    public function formulaireModification(string $id): void
    {
        $trajet = $this->trouverTrajet($id);
        if ($trajet === null) {
            return;
        }

        $trajet['date_depart'] = $this->datePourFormulaire($trajet['date_depart']);
        $this->afficherFormulaire(
            $trajet,
            [],
            '/trajets/' . $trajet['id'] . '/modifier',
            'Modifier un trajet'
        );
    }

    public function modifier(string $id): void
    {
        $this->verifierJetonCsrf();
        $trajetExistant = $this->trouverTrajet($id);
        if ($trajetExistant === null) {
            return;
        }

        [$donnees, $erreurs, $dateDepart, $erreursChamps] = $this->lireFormulaire();
        if ($erreurs !== []) {
            \Flight::response()->status(422);
            $this->afficherFormulaire(
                $donnees,
                $erreurs,
                '/trajets/' . $trajetExistant['id'] . '/modifier',
                'Modifier un trajet',
                $erreursChamps
            );
            return;
        }

        $this->modele->modifier(
            $trajetExistant['id'],
            $donnees['ligne_id'],
            $donnees['vehicule_id'],
            $donnees['chauffeur_id'],
            $dateDepart,
            $donnees['statut']
        );
        $this->definirMessageFlash('succes', 'Le trajet a été modifié.');
        \Flight::redirect('/trajets/' . $trajetExistant['id']);
    }

    public function supprimer(string $id): void
    {
        $this->verifierJetonCsrf();
        $trajet = $this->trouverTrajet($id);
        if ($trajet === null) {
            return;
        }

        $connexion = Database::getConnection();
        $connexion->beginTransaction();
        try {
            if (!$this->modele->supprimer($trajet['id'])) {
                $connexion->rollBack();
                $this->definirMessageFlash(
                    'erreur',
                    'Ce trajet ne peut pas être supprimé car il possède des commandes ou des réservations.'
                );
                \Flight::redirect('/trajets/' . $trajet['id']);
                return;
            }

            $userId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
            AuditLogModel::enregistrer($userId, 'trajet.deleted', 'trajet', $trajet['id']);
            $connexion->commit();
        } finally {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
        }

        $this->definirMessageFlash('succes', 'Le trajet a été supprimé.');
        \Flight::redirect('/trajets');
    }

    private function afficherFormulaire(
        array $trajet,
        array $erreurs,
        string $action,
        string $titre,
        array $erreursChamps = []
    ): void {
        \Flight::render('trajets/formulaire.twig', [
            'title' => $titre . ' — Taxi Brousse',
            'trajet' => $trajet,
            'erreurs' => $erreurs,
            'action' => $action,
            'titre' => $titre,
            'references' => $this->modele->obtenirReferences(),
            'jeton_csrf' => $this->obtenirJetonCsrf(),
            'erreurs_champs' => $erreursChamps,
        ]);
    }

    private function lireFormulaire(): array
    {
        $donneesSaisies = \Flight::request()->data;
        $trajet = [];
        $erreurs = [];
        $erreursChamps = [];
        $references = $this->modele->obtenirReferences();

        foreach ([
            'ligne_id' => 'lignes',
            'vehicule_id' => 'vehicules',
            'chauffeur_id' => 'chauffeurs',
        ] as $champ => $groupe) {
            $valeur = filter_var($donneesSaisies[$champ] ?? null, FILTER_VALIDATE_INT);
            $idsDisponibles = array_map('intval', array_column($references[$groupe], 'id'));
            if ($valeur === false || !in_array($valeur, $idsDisponibles, true)) {
                $trajet[$champ] = '';
                $message = 'Sélectionnez une valeur valide pour ' . $this->libelleChamp($champ) . '.';
                $erreurs[] = $message;
                $erreursChamps[$champ][] = $message;
            } else {
                $trajet[$champ] = $valeur;
            }
        }

        $dateSaisie = $donneesSaisies['date_depart'] ?? null;
        $dateDepart = null;
        if (is_string($dateSaisie)) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $dateSaisie);
            $erreursDate = DateTimeImmutable::getLastErrors();
            if ($date !== false
                && ($erreursDate === false
                    || ($erreursDate['warning_count'] === 0 && $erreursDate['error_count'] === 0))
                && $date->format('Y-m-d\TH:i') === $dateSaisie
            ) {
                $dateDepart = $date->format('Y-m-d H:i:s');
            }
        }

        $trajet['date_depart'] = is_string($dateSaisie) ? $dateSaisie : '';
        if ($dateDepart === null) {
            $message = 'Saisissez une date de départ valide.';
            $erreurs[] = $message;
            $erreursChamps['date_depart'][] = $message;
        }

        $statut = $donneesSaisies['statut'] ?? null;
        if (!is_string($statut) || !in_array($statut, self::STATUTS, true)) {
            $trajet['statut'] = 'planifie';
            $message = 'Sélectionnez un état valide.';
            $erreurs[] = $message;
            $erreursChamps['statut'][] = $message;
        } else {
            $trajet['statut'] = $statut;
        }

        return [$trajet, $erreurs, $dateDepart ?? '', $erreursChamps];
    }

    private function trouverTrajet(string $id): ?array
    {
        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $trajet = $identifiant === false ? null : $this->modele->obtenirParId($identifiant);

        if ($trajet === null) {
            \Flight::notFound();
        }

        return $trajet;
    }

    private function obtenirJetonCsrf(): string
    {
        if (!isset($_SESSION['jeton_csrf_trajets'])) {
            $_SESSION['jeton_csrf_trajets'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['jeton_csrf_trajets'];
    }

    private function verifierJetonCsrf(): void
    {
        $jetonRecu = \Flight::request()->data['_jeton_csrf'] ?? null;
        $jetonAttendu = $_SESSION['jeton_csrf_trajets'] ?? null;

        if (!is_string($jetonRecu)
            || !is_string($jetonAttendu)
            || !hash_equals($jetonAttendu, $jetonRecu)
        ) {
            \Flight::halt(403, 'Le formulaire a expiré. Veuillez réessayer.');
        }
    }

    private function definirMessageFlash(string $type, string $message): void
    {
        $_SESSION['message_flash_trajets'] = ['type' => $type, 'message' => $message];
    }

    private function prendreMessageFlash(): ?array
    {
        $flash = $_SESSION['message_flash_trajets'] ?? null;
        unset($_SESSION['message_flash_trajets']);

        if (!is_array($flash)
            || !isset($flash['type'], $flash['message'])
            || !is_string($flash['type'])
            || !is_string($flash['message'])
        ) {
            return null;
        }

        return $flash;
    }

    private function datePourFormulaire(string $date): string
    {
        $dateFormatee = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date);

        return $dateFormatee === false ? '' : $dateFormatee->format('Y-m-d\TH:i');
    }

    private function libelleChamp(string $champ): string
    {
        return [
            'ligne_id' => 'la ligne',
            'vehicule_id' => 'le véhicule',
            'chauffeur_id' => 'le chauffeur',
        ][$champ];
    }
}
