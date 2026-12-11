<?php

namespace App\Controllers;

use App\Models\HomeModel;
use App\Models\UserPreferenceModel;

class HomeController
{
    private HomeModel $modele;

    public function __construct()
    {
        $this->modele = new HomeModel();
    }

    public function index(): void
    {
        $preferences = (new UserPreferenceModel())->obtenir((int) $_SESSION['user']['id']);
        \Flight::render('pages/home.twig', [
            'title' => 'Tableau de bord — Taxi Brousse',
            'indicateurs' => $this->modele->obtenirIndicateurs(),
            'prochains_departs' => $this->modele->obtenirProchainsDeparts(),
            'alertes' => $this->modele->obtenirAlertes(),
            'notifications_enabled' => $preferences['notifications_enabled'],
        ]);
    }
}
