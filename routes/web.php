<?php

use App\Controllers\HomeController;
use App\Controllers\ControleurClients;
use App\Controllers\ControleurCommandes;
use App\Controllers\ControleurLignes;
use App\Controllers\ControleurTrajets;
use App\Controllers\AuthController;
use App\Controllers\PassengerController;
use App\Controllers\AdminController;
use App\Controllers\ProfileController;

Flight::route('GET /', [HomeController::class, 'index']);
Flight::route('GET /inscription', [AuthController::class, 'registerForm']);
Flight::route('POST /inscription', [AuthController::class, 'register']);
Flight::route('GET /connexion', [AuthController::class, 'loginForm']);
Flight::route('POST /connexion', [AuthController::class, 'login']);
Flight::route('GET /mot-de-passe/oublie', [AuthController::class, 'forgotPasswordForm']);
Flight::route('POST /mot-de-passe/oublie', [AuthController::class, 'requestPasswordReset']);
Flight::route('GET /mot-de-passe/reinitialiser', [AuthController::class, 'resetPasswordForm']);
Flight::route('POST /mot-de-passe/reinitialiser', [AuthController::class, 'resetPassword']);
Flight::route('GET /verification/renvoyer', [AuthController::class, 'resendVerificationForm']);
Flight::route('POST /verification/renvoyer', [AuthController::class, 'requestEmailVerification']);
Flight::route('GET /verification/confirmer', [AuthController::class, 'confirmEmailForm']);
Flight::route('POST /verification/confirmer', [AuthController::class, 'confirmEmail']);
Flight::route('POST /deconnexion', [AuthController::class, 'logout']);
Flight::route('GET /passagers', [PassengerController::class, 'index']);
Flight::route('GET /administration', [AdminController::class, 'index']);
Flight::route('POST /administration/utilisateurs/@id/role', [AdminController::class, 'changerRole']);
Flight::route('GET /admin/journal', [AdminController::class, 'journal']);
Flight::route('GET /profil', [ProfileController::class, 'show']);
Flight::route('POST /profil', [ProfileController::class, 'update']);
Flight::route('POST /profil/preferences', [ProfileController::class, 'updatePreferences']);
Flight::route('POST /profil/mot-de-passe', [ProfileController::class, 'changePassword']);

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
Flight::route('POST /commandes/@id/confirmer', [ControleurCommandes::class, 'confirmer']);
Flight::route('POST /commandes/@id/annuler', [ControleurCommandes::class, 'annuler']);
Flight::route('POST /commandes/@id/corbeille', [ControleurCommandes::class, 'mettreEnCorbeille']);
Flight::route('POST /commandes/@id/restaurer', [ControleurCommandes::class, 'restaurer']);
Flight::route('POST /commandes/@id/supprimer-definitivement', [ControleurCommandes::class, 'supprimerDefinitivement']);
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
