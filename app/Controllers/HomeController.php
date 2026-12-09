<?php

namespace App\Controllers;

use App\Models\HomeModel;

class HomeController
{
    private HomeModel $modele;

    public function __construct()
    {
        $this->modele = new HomeModel();
    }

    public function index(): void
    {
        \Flight::render('pages/home.twig', [
            'title' => 'Tableau de bord — Taxi Brousse',
            'indicateurs' => $this->modele->obtenirIndicateurs(),
            'prochains_departs' => $this->modele->obtenirProchainsDeparts(),
        ]);
    }
}
