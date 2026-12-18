<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../controller/ReservationController.php';
require_once __DIR__ . '/../models/ReservationModel.php';
use controller\ReservationController;
use models\ReservationModels;
use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

Flight::map('db', static function (): PDO {
    return Database::connexion();
});

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});
// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
Flight::route('POST /reserver', function () {
    $pdo = Flight::db();
    $controller = new ReservationController($pdo);
    $controller->insertReservation();
});
Flight::set('flight.log_errors', true);
Flight::map('error', function (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine();
});
Flight::route('POST /annuler/@id', function(){
    $pdo = Flight::db();
    $controller = new ReservationController($pdo);
});

Flight::start();
