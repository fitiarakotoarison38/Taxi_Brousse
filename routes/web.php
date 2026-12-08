<?php

use App\Controllers\HomeController;
use App\Controllers\ControleurClients;

Flight::route('GET /', [HomeController::class, 'index']);
Flight::route('GET /clients', [ControleurClients::class, 'liste']);
Flight::route('GET /clients/nouveau', [ControleurClients::class, 'nouveau']);
Flight::route('POST /clients/nouveau', [ControleurClients::class, 'creer']);
Flight::route('GET /clients/@id/modifier', [ControleurClients::class, 'formulaireModification']);
Flight::route('POST /clients/@id/modifier', [ControleurClients::class, 'modifier']);
Flight::route('POST /clients/@id/supprimer', [ControleurClients::class, 'supprimer']);
Flight::route('GET /clients/@id', [ControleurClients::class, 'detail']);
