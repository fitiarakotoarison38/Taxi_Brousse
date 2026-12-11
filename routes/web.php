<?php

use App\Controllers\HomeController;
use App\Controllers\ControleurClients;
use App\Controllers\ControleurCommandes;
use App\Controllers\ControleurLignes;
use App\Controllers\ControleurTrajets;
use App\Controllers\AuthController;
use App\Controllers\PassengerController;
use App\Controllers\AdminController;

Flight::route('GET /', [HomeController::class, 'index']);
Flight::route('GET /inscription', [AuthController::class, 'registerForm']);
Flight::route('POST /inscription', [AuthController::class, 'register']);
Flight::route('GET /connexion', [AuthController::class, 'loginForm']);
Flight::route('POST /connexion', [AuthController::class, 'login']);
Flight::route('POST /deconnexion', [AuthController::class, 'logout']);
Flight::route('GET /passagers', [PassengerController::class, 'index']);
Flight::route('GET /administration', [AdminController::class, 'index']);

Flight::route('GET /lignes', [ControleurLignes::class, 'liste']);
Flight::route('GET /lignes/nouveau', [ControleurLignes::class, 'nouveau']);
Flight::route('POST /lignes/nouveau', [ControleurLignes::class, 'creer']);
Flight::route('GET /lignes/@id/modifier', [ControleurLignes::class, 'formulaireModification']);
Flight::route('POST /lignes/@id/modifier', [ControleurLignes::class, 'modifier']);
Flight::route('POST /lignes/@id/supprimer', [ControleurLignes::class, 'supprimer']);
Flight::route('GET /lignes/@id', [ControleurLignes::class, 'detail']);
Flight::route('GET /trajets/nouveau', [ControleurTrajets::class, 'nouveau']);
Flight::route('POST /trajets/nouveau', [ControleurTrajets::class, 'creer']);
Flight::route('GET /trajets/@id/modifier', [ControleurTrajets::class, 'formulaireModification']);
Flight::route('POST /trajets/@id/modifier', [ControleurTrajets::class, 'modifier']);
Flight::route('POST /trajets/@id/supprimer', [ControleurTrajets::class, 'supprimer']);
Flight::route('GET /trajets', [ControleurTrajets::class, 'liste']);
Flight::route('GET /trajets/@id', [ControleurTrajets::class, 'detail']);
Flight::route('GET /commandes', [ControleurCommandes::class, 'liste']);
Flight::route('GET /commandes/nouveau', [ControleurCommandes::class, 'nouveau']);
Flight::route('POST /commandes/nouveau', [ControleurCommandes::class, 'creer']);
Flight::route('GET /commandes/historique', [ControleurCommandes::class, 'historique']);
Flight::route('GET /commandes/corbeille', [ControleurCommandes::class, 'corbeille']);
Flight::route('GET /commandes/@id/modifier', [ControleurCommandes::class, 'formulaireModification']);
Flight::route('POST /commandes/@id/modifier', [ControleurCommandes::class, 'modifier']);
Flight::route('POST /commandes/@id/annuler', [ControleurCommandes::class, 'annuler']);
Flight::route('POST /commandes/@id/corbeille', [ControleurCommandes::class, 'mettreEnCorbeille']);
Flight::route('POST /commandes/@id/restaurer', [ControleurCommandes::class, 'restaurer']);
Flight::route('GET /commandes/@id', [ControleurCommandes::class, 'detail']);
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
