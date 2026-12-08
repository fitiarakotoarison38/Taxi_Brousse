<?php

namespace App\Controllers;

use App\Models\PassengerModel;
use App\Support\Authorization;

final class PassengerController
{
    public function index(): void
    {
        Authorization::requireLogin();
        \Flight::render('pages/passengers.twig', [
            'title' => 'Passagers',
            'passengers' => (new PassengerModel())->all(),
        ]);
    }
}
