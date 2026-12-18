<?php
namespace controller;
use models\ReservationModels;
use DateTime;
use Flight;
class ReservationController
{
    public function insertReservation():void 
    {
        $req = Flight::request()->data;
        /// prise de donnée
        $client = (string) ($req->client);
        $Menu = (string) ($req->menu);
        $nbcouvert = (int) ($req->couverts);
        $dated = trim((string) ($req->date_debut));
        $datef = trim((string) ($req->date_fin));
        $dateJ = trim((string) ($req->date_jour));
        $modelReservation = new ReservationModels(Flight::db());
        $status = true;
        $montant = $modelReservation->calculMontant($nbcouvert,$Menu,$dated,$datef);
        $errors = [];
        $veriffR1 = $modelReservation->R1($client , $nbcouvert ,$Menu);
        if(!$veriffR1){
            $errors['R1'] = 'Nom invalide (1 à 40 caractères) ou nombre de couverts hors limites ou Menu Invalide.';
            $status = false;
        }
        $dateDebut = DateTime::createFromFormat("!Y-m-d", $dated);
        $dateFin   = DateTime::createFromFormat("!Y-m-d", $datef);
        $dateJour  = DateTime::createFromFormat("!Y-m-d", $dateJ);
        $veriffR2 = $modelReservation->R2($dateDebut,$dateFin);
        if(!$veriffR2){
            $errors['R2'] = "Date du debut superieur à la date de fin ou la réservation est superieur 5";
            $status = false;
        }
        $veriffR3 = $modelReservation->R3($dateJour,$dateDebut);
        if(!$veriffR3){
            $errors['R3'] = "Le premiere jour doit etre aux moins 2 jours apres la date du jours";
            $status = false;
        }
        $veriffR4 = $modelReservation->R4($dateDebut,$dateFin,$nbcouvert);
        if(!$veriffR4){
            $errors['R4'] = "Trop de couvert";
            $status = false;
        }

        $modelReservation->doReservationConf($client,$nbcouvert,$Menu,$dateDebut,$dateFin,$dateJour,$status,$montant);
        
    } 
}

?>