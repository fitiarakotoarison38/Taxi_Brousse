<?php

namespace App\Controllers;

use App\Database\Database;
use App\Models\AuditLogModel;
use App\Models\ModeleLigne;
use App\Support\OptionsListe;

class ControleurLignes
{
    private ModeleLigne $modele;

    public function __construct()
    {
        $this->modele = new ModeleLigne();
    }

    public function liste(): void
    {
        $options = OptionsListe::normaliser(
            \Flight::request()->query->getData(),
            ['depart', 'arrivee'],
            ['avec_trajets', 'sans_trajets'],
            'depart'
        );
        $pagination = OptionsListe::creerPagination(
            $options,
            $this->modele->compterTous($options),
            '/lignes'
        );

        \Flight::render('lignes/index.twig', [
            'title' => 'Lignes — Taxi Brousse',
            'lignes' => $this->modele->obtenirTous(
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
            $this->ligneVide(),
            [],
            '/lignes/nouveau',
            'Ajouter une ligne'
        );
    }

    public function creer(): void
    {
        $this->verifierJetonCsrf();
        [$donnees, $erreurs, $erreursChamps] = $this->lireFormulaire();

        if ($erreurs !== []) {
            \Flight::response()->status(422);
            $this->afficherFormulaire(
                $donnees,
                $erreurs,
                '/lignes/nouveau',
                'Ajouter une ligne',
                $erreursChamps
            );
            return;
        }

        $id = $this->modele->creer(
            $donnees['nom_gare_depart'],
            $donnees['ville_depart'],
            $donnees['nom_gare_arrivee'],
            $donnees['ville_arrivee']
        );

        if ($id === null) {
            \Flight::response()->status(422);
            $this->afficherFormulaire(
                $donnees,
                ['Cette ligne existe déjà ou les deux gares sont identiques.'],
                '/lignes/nouveau',
                'Ajouter une ligne'
            );
            return;
        }

        $this->definirMessageFlash('succes', 'La ligne a été créée.');
        \Flight::redirect('/lignes/' . $id);
    }

    public function detail(string $id): void
    {
        $ligne = $this->trouverLigne($id);
        if ($ligne === null) {
            return;
        }

        \Flight::render('lignes/detail.twig', [
            'title' => 'Ligne — Taxi Brousse',
            'ligne' => $ligne,
            'jeton_csrf' => $this->obtenirJetonCsrf(),
            'flash' => $this->prendreMessageFlash(),
        ]);
    }

    public function formulaireModification(string $id): void
    {
        $ligne = $this->trouverLigne($id);
        if ($ligne === null) {
            return;
        }

        if ($this->modele->estUtiliseeParTrajets($ligne['id'])) {
            $this->definirMessageFlash(
                'erreur',
                'Cette ligne ne peut pas être modifiée car elle est utilisée par un trajet.'
            );
            \Flight::redirect('/lignes/' . $ligne['id']);
            return;
        }

        $this->afficherFormulaire(
            $ligne,
            [],
            '/lignes/' . $ligne['id'] . '/modifier',
            'Modifier une ligne'
        );
    }

    public function modifier(string $id): void
    {
        $this->verifierJetonCsrf();
        $ligneExistante = $this->trouverLigne($id);
        if ($ligneExistante === null) {
            return;
        }

        if ($this->modele->estUtiliseeParTrajets($ligneExistante['id'])) {
            $this->definirMessageFlash(
                'erreur',
                'Cette ligne ne peut pas être modifiée car elle est utilisée par un trajet.'
            );
            \Flight::redirect('/lignes/' . $ligneExistante['id']);
            return;
        }

        [$donnees, $erreurs, $erreursChamps] = $this->lireFormulaire();
        if ($erreurs !== []) {
            \Flight::response()->status(422);
            $this->afficherFormulaire(
                $donnees,
                $erreurs,
                '/lignes/' . $ligneExistante['id'] . '/modifier',
                'Modifier une ligne',
                $erreursChamps
            );
            return;
        }

        if (!$this->modele->modifier(
            $ligneExistante['id'],
            $donnees['nom_gare_depart'],
            $donnees['ville_depart'],
            $donnees['nom_gare_arrivee'],
            $donnees['ville_arrivee']
        )) {
            \Flight::response()->status(422);
            $this->afficherFormulaire(
                $donnees,
                ['Cette ligne existe déjà ou les deux gares sont identiques.'],
                '/lignes/' . $ligneExistante['id'] . '/modifier',
                'Modifier une ligne'
            );
            return;
        }

        $this->definirMessageFlash('succes', 'La ligne a été modifiée.');
        \Flight::redirect('/lignes/' . $ligneExistante['id']);
    }

    public function supprimer(string $id): void
    {
        $this->verifierJetonCsrf();
        $ligne = $this->trouverLigne($id);
        if ($ligne === null) {
            return;
        }

        $connexion = Database::getConnection();
        $connexion->beginTransaction();
        try {
            if (!$this->modele->supprimer($ligne['id'])) {
                $connexion->rollBack();
                $this->definirMessageFlash(
                    'erreur',
                    'Cette ligne ne peut pas être supprimée car elle est utilisée par un trajet.'
                );
                \Flight::redirect('/lignes/' . $ligne['id']);
                return;
            }

            $userId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
            AuditLogModel::enregistrer($userId, 'ligne.deleted', 'ligne', $ligne['id']);
            $connexion->commit();
        } finally {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
        }

        $this->definirMessageFlash('succes', 'La ligne a été supprimée.');
        \Flight::redirect('/lignes');
    }

    private function afficherFormulaire(
        array $ligne,
        array $erreurs,
        string $action,
        string $titre,
        array $erreursChamps = []
    ): void {
        \Flight::render('lignes/formulaire.twig', [
            'title' => $titre . ' — Taxi Brousse',
            'ligne' => $ligne,
            'erreurs' => $erreurs,
            'action' => $action,
            'titre' => $titre,
            'jeton_csrf' => $this->obtenirJetonCsrf(),
            'erreurs_champs' => $erreursChamps,
        ]);
    }

    private function lireFormulaire(): array
    {
        $donneesSaisies = \Flight::request()->data;
        $champs = [
            'nom_gare_depart' => 'Le nom de la gare de départ',
            'ville_depart' => 'La ville de départ',
            'nom_gare_arrivee' => 'Le nom de la gare d’arrivée',
            'ville_arrivee' => 'La ville d’arrivée',
        ];
        $ligne = [];
        $erreurs = [];
        $erreursChamps = [];

        foreach ($champs as $champ => $libelle) {
            $valeur = $donneesSaisies[$champ] ?? null;
            if (!is_string($valeur) || trim($valeur) === '') {
                $ligne[$champ] = '';
                $message = $libelle . ' est obligatoire.';
                $erreurs[] = $message;
                $erreursChamps[$champ][] = $message;
            } else {
                $ligne[$champ] = trim($valeur);
            }
        }

        if ($erreurs === []
            && $ligne['nom_gare_depart'] === $ligne['nom_gare_arrivee']
            && $ligne['ville_depart'] === $ligne['ville_arrivee']
        ) {
            $message = 'La gare de départ et la gare d’arrivée doivent être différentes.';
            $erreurs[] = $message;
            $erreursChamps['nom_gare_arrivee'][] = $message;
        }

        return [$ligne, $erreurs, $erreursChamps];
    }

    private function ligneVide(): array
    {
        return [
            'nom_gare_depart' => '',
            'ville_depart' => '',
            'nom_gare_arrivee' => '',
            'ville_arrivee' => '',
        ];
    }

    private function trouverLigne(string $id): ?array
    {
        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $ligne = $identifiant === false ? null : $this->modele->obtenirParId($identifiant);

        if ($ligne === null) {
            \Flight::notFound();
        }

        return $ligne;
    }

    private function obtenirJetonCsrf(): string
    {
        if (!isset($_SESSION['jeton_csrf_lignes'])) {
            $_SESSION['jeton_csrf_lignes'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['jeton_csrf_lignes'];
    }

    private function verifierJetonCsrf(): void
    {
        $jetonRecu = \Flight::request()->data['_jeton_csrf'] ?? null;
        $jetonAttendu = $_SESSION['jeton_csrf_lignes'] ?? null;

        if (!is_string($jetonRecu)
            || !is_string($jetonAttendu)
            || !hash_equals($jetonAttendu, $jetonRecu)
        ) {
            \Flight::halt(403, 'Le formulaire a expiré. Veuillez réessayer.');
        }
    }

    private function definirMessageFlash(string $type, string $message): void
    {
        $_SESSION['message_flash_lignes'] = ['type' => $type, 'message' => $message];
    }

    private function prendreMessageFlash(): ?array
    {
        $flash = $_SESSION['message_flash_lignes'] ?? null;
        unset($_SESSION['message_flash_lignes']);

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
