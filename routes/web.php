<?php

use App\Controllers\HomeController;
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
