<?php

use App\Controllers\HomeController;
use App\Controllers\ControleurClients;
use App\Controllers\ControleurTrajets;

Flight::route('GET /', [HomeController::class, 'index']);
Flight::route('GET /trajets', [ControleurTrajets::class, 'liste']);
Flight::route('GET /trajets/@id', [ControleurTrajets::class, 'detail']);
Flight::route('GET /clients', [ControleurClients::class, 'liste']);
Flight::route('GET /clients/nouveau', [ControleurClients::class, 'nouveau']);
Flight::route('POST /clients/nouveau', [ControleurClients::class, 'creer']);
Flight::route('GET /clients/@id/modifier', [ControleurClients::class, 'formulaireModification']);
Flight::route('POST /clients/@id/modifier', [ControleurClients::class, 'modifier']);
Flight::route('POST /clients/@id/supprimer', [ControleurClients::class, 'supprimer']);
Flight::route('GET /clients/@id', [ControleurClients::class, 'detail']);

Flight::map('notFound', static function (): void {
    Flight::response()->status(404);
    Flight::render('pages/not-found.twig', [
        'title' => 'Page introuvable — Taxi Brousse',
    ]);
});
