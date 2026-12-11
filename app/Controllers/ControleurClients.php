<?php

namespace App\Controllers;

use App\Database\Database;
use App\Models\AuditLogModel;
use App\Models\ModeleClient;

class ControleurClients
{
    private ModeleClient $modele;

    public function __construct()
    {
        $this->modele = new ModeleClient();
    }

    public function liste(): void
    {
        \Flight::render('clients/index.twig', [
            'clients' => $this->modele->obtenirTous(),
            'flash' => $this->prendreMessageFlash(),
        ]);
    }

    public function nouveau(): void
    {
        $this->afficherFormulaire(
            ['nom' => '', 'telephone' => ''],
            [],
            '/clients/nouveau',
            'Ajouter un client'
        );
    }

    public function creer(): void
    {
        $this->verifierJetonCsrf();
        [$client, $erreurs] = $this->lireFormulaire();

        if ($erreurs !== []) {
            \Flight::response()->status(422);
            $this->afficherFormulaire($client, $erreurs, '/clients/nouveau', 'Ajouter un client');
            return;
        }

        $id = $this->modele->creer($client['nom'], $this->telephoneOuNull($client['telephone']));
        $this->definirMessageFlash('succes', 'Le client a été ajouté.');
        \Flight::redirect('/clients/' . $id);
    }

    public function detail(string $id): void
    {
        \Flight::render('clients/detail.twig', [
            'client' => $this->trouverClient($id),
            'jeton_csrf' => $this->obtenirJetonCsrf(),
            'flash' => $this->prendreMessageFlash(),
        ]);
    }

    public function formulaireModification(string $id): void
    {
        $client = $this->trouverClient($id);
        $this->afficherFormulaire(
            $client,
            [],
            '/clients/' . $client['id'] . '/modifier',
            'Modifier un client'
        );
    }

    public function modifier(string $id): void
    {
        $this->verifierJetonCsrf();
        $clientExistant = $this->trouverClient($id);
        [$client, $erreurs] = $this->lireFormulaire();
        $client['id'] = $clientExistant['id'];

        if ($erreurs !== []) {
            \Flight::response()->status(422);
            $this->afficherFormulaire(
                $client,
                $erreurs,
                '/clients/' . $clientExistant['id'] . '/modifier',
                'Modifier un client'
            );
            return;
        }

        $this->modele->modifier(
            $clientExistant['id'],
            $client['nom'],
            $this->telephoneOuNull($client['telephone'])
        );
        $this->definirMessageFlash('succes', 'Les renseignements du client ont été modifiés.');
        \Flight::redirect('/clients/' . $clientExistant['id']);
    }

    public function supprimer(string $id): void
    {
        $this->verifierJetonCsrf();
        $client = $this->trouverClient($id);
        $connexion = Database::getConnection();
        $connexion->beginTransaction();
        try {
            if (!$this->modele->supprimer($client['id'])) {
                $connexion->rollBack();
                $this->definirMessageFlash(
                    'erreur',
                    'Ce client ne peut pas être supprimé, car il possède des réservations.'
                );
                \Flight::redirect('/clients/' . $client['id']);
                return;
            }

            $userId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
            AuditLogModel::enregistrer($userId, 'client.deleted', 'client', $client['id']);
            $connexion->commit();
        } finally {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
        }

        $this->definirMessageFlash('succes', 'Le client a été supprimé.');
        \Flight::redirect('/clients');
    }

    private function afficherFormulaire(
        array $client,
        array $erreurs,
        string $action,
        string $titre
    ): void {
        \Flight::render('clients/formulaire.twig', [
            'client' => $client,
            'erreurs' => $erreurs,
            'action' => $action,
            'titre' => $titre,
            'jeton_csrf' => $this->obtenirJetonCsrf(),
        ]);
    }

    private function lireFormulaire(): array
    {
        $donnees = \Flight::request()->data;
        $nomSaisi = $donnees['nom'] ?? null;
        $telephoneSaisi = $donnees['telephone'] ?? '';
        $erreurs = [];

        if (!is_string($nomSaisi)) {
            $nom = '';
            $erreurs[] = 'Saisissez un nom valide.';
        } else {
            $nom = trim($nomSaisi);
            if ($nom === '') {
                $erreurs[] = 'Le nom du client est obligatoire.';
            }
        }

        if (!is_string($telephoneSaisi)) {
            $telephone = '';
            $erreurs[] = 'Saisissez un numéro de téléphone valide.';
        } else {
            $telephone = trim($telephoneSaisi);
        }

        return [
            ['nom' => $nom, 'telephone' => $telephone],
            $erreurs,
        ];
    }

    private function trouverClient(string $id): array
    {
        $identifiant = filter_var(
            $id,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($identifiant === false) {
            \Flight::halt(404, 'Client introuvable.');
        }

        $client = $this->modele->obtenirParId($identifiant);
        if ($client === null) {
            \Flight::halt(404, 'Client introuvable.');
        }

        return $client;
    }

    private function obtenirJetonCsrf(): string
    {
        if (!isset($_SESSION['jeton_csrf_clients'])) {
            $_SESSION['jeton_csrf_clients'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['jeton_csrf_clients'];
    }

    private function verifierJetonCsrf(): void
    {
        $jetonRecu = \Flight::request()->data['_jeton_csrf'] ?? null;
        $jetonAttendu = $_SESSION['jeton_csrf_clients'] ?? null;

        if (!is_string($jetonRecu)
            || !is_string($jetonAttendu)
            || !hash_equals($jetonAttendu, $jetonRecu)
        ) {
            \Flight::halt(403, 'Le formulaire a expiré. Veuillez réessayer.');
        }
    }

    private function definirMessageFlash(string $type, string $message): void
    {
        $_SESSION['message_flash_clients'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    private function prendreMessageFlash(): ?array
    {
        $flash = $_SESSION['message_flash_clients'] ?? null;
        unset($_SESSION['message_flash_clients']);

        if (!is_array($flash)
            || !isset($flash['type'], $flash['message'])
            || !is_string($flash['type'])
            || !is_string($flash['message'])
        ) {
            return null;
        }

        return $flash;
    }

    private function telephoneOuNull(string $telephone): ?string
    {
        return $telephone === '' ? null : $telephone;
    }
}
