<?php

namespace App\Controllers;

use App\Models\HomeModel;

class HomeController
{
    public function index(): void
    {
        $model = new HomeModel();

        \Flight::render('pages/home.twig', [
            'title' => 'Flight PHP MVC',
            'message' => $model->getWelcomeMessage(),
        ]);
    }
}
