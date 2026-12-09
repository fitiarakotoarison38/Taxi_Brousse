<?php

namespace App\Controllers;

use App\Models\ModeleTrajet;

class ControleurTrajets
{
    private ModeleTrajet $modele;

    public function __construct()
    {
        $this->modele = new ModeleTrajet();
    }

    public function liste(): void
    {
        \Flight::render('trajets/index.twig', [
            'title' => 'Trajets — Taxi Brousse',
            'trajets' => $this->modele->obtenirTous(),
        ]);
    }

    public function detail(string $id): void
    {
        $identifiant = filter_var(
            $id,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($identifiant === false) {
            $this->afficherIntrouvable();
            return;
        }

        $trajet = $this->modele->obtenirParId($identifiant);
        if ($trajet === null) {
            $this->afficherIntrouvable();
            return;
        }

        \Flight::render('trajets/detail.twig', [
            'title' => 'Trajet — Taxi Brousse',
            'trajet' => $trajet,
        ]);
    }

    private function afficherIntrouvable(): void
    {
        \Flight::response()->status(404);
        \Flight::render('pages/not-found.twig', [
            'title' => 'Page introuvable — Taxi Brousse',
        ]);
    }
}
