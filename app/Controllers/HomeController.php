<?php

namespace App\Controllers;

class HomeController
{
    public function index(): void
    {
        \Flight::render('pages/home.twig', [
            'title' => 'Taxi Brousse',
        ]);
    }
}
