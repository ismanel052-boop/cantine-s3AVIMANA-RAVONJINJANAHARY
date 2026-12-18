<?php
namespace models;
use PDO;
use DateTime;
class ReservationModels
{
public function __construct(private PDO $db) {}

 public function base(int $couvert, string $menu, string $dateDebut, string $dateFin): int
    {
        $stmt = $this->db->prepare('SELECT prix FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        $prix = $stmt->fetchColumn();

        if ($prix === false) {
            throw new InvalidArgumentException("Menu introuvable : $menu");
        }

        $debut = new DateTime($dateDebut);
        $fin   = new DateTime($dateFin);

        if ($fin < $debut) {
            throw new InvalidArgumentException('Erreur');
        }
        $jours = $debut->diff($fin)->days + 1;
        $repas = $couvert * $jours;

        return $repas * (int) $prix;
    }

public function majoration(int $base): int
{
    return (int) round($base * 1.10);
}

public function remise(int $base): int
{
    return (int) round($base * 0.90);
}

public function arrondi(int $montant): int
{
    return intdiv($montant + 99, 100) * 100;
}

public function calculMontant(int $couvert, string $menu, string $dateDebut, string $dateFin): int
{
    $debut = new DateTime($dateDebut);
    $fin   = new DateTime($dateFin);
    $jours = $debut->diff($fin)->days + 1;
    $repas = $couvert * $jours;

    $montant = $this->base($couvert, $menu, $dateDebut, $dateFin);

    $aujourdhui = new DateTime('today');
    $ecart = (int) $aujourdhui->diff(new DateTime($dateDebut))->format('%r%a');

    if ($ecart >= 2 && $ecart <= 4) {
        $montant = $this->majoration($montant);
    }

    if ($repas >= 100) {
        $montant = $this->remise($montant);
    }

    return $this->arrondi($montant);
}

public function doReservationConf(string $client, int $nbCouvert, string $Menu,DateTime $dated, DateTime $datef ,DateTime $dateJ ,bool $validiter,int $montant):void 
{
    $sql = "INSERT INTO reservations
    (client,menu,couverts,date_debut,date_fin,montant,date_reservation,date_annulation,remboursement,statut) 
    values(:client,:menu,:couvert,:date_debut,:date_fin,:montant,:date_reservation,:date_annulation,:remboursement,:statut)";
    $status = "confirmee";
    if(!$validiter){
        $status = "annulee";
    }
    $stmt = $this->db->prepare($sql);
    $stmt->execute([
        ':client' =>$client,
        ':menu'  =>$Menu,
        ':couvert' =>$nbCouvert,
        ':date_debut' =>$dated->format("Y-m-d"),
        ':date_fin' => $datef->format("Y-m-d"),
        ':montant' => $montant,
        ':date_reservation'=> $dateJ->format("Y-m-d"),
        ':date_annulation' => ($status === 'annulee') ? $dateJ->format('Y-m-d') : null,
        ':remboursement' => 0,
        ':statut' => $status,

    ]);
}
public function saisieCorrect(string $name):bool
{
    $namewcase = trim($name);
    $nbChar = strlen($namewcase);
    if($nbChar == 0){
        return false;
    }
    if($nbChar > 40){
        return false;
    }
    return true;
}
public function ListMenu():array 
{
    $sql = "SELECT * FROM Menu";
    return  $this->db->query($sql)->fetchAll();
}
public function isInMenu(string $menus){
    $menu = $this->ListMenu();
    foreach($menu as $men){
        if($menu["code"] === $menus){
            return false;
            break;
        }
    }
    return true;
}
    public function couvertConf(int $nbCouvert):bool
    {
        if($nbCouvert < 0 || $nbCouvert > 50){
            return false;
        }
        if(is_float($nbCouvert) || !is_int($nbCouvert)){
            return false;
        }
        return true;
    } 
    public function R1(string $name , int $nbCouvert,$menu):bool 
    {
        return $this->couvertConf($nbCouvert) && $this->saisieCorrect($name) && $this->isInMenu($menu);
    }
    public function R2(DateTime $debut ,DateTime $fin):bool 
    {
        if($debut > $fin){
            return false;
        }
        $difference = $debut->diff($fin);
        if($difference->days > 5){
            return false;
        }
        return true;
    }
    function R3(DateTime $jour, DateTime $debut): bool
{
    $ecart = $jour->diff($debut);
    $jours = $ecart->days === false ? 0 : $ecart->days;

    if ($ecart->invert === 1) {
        return false;
    }

    if ($jours >= 2) {
        return true;
    }

    return false;
}   

public function totalCouvertDelai(DateTime $debut, DateTime $fin): array
{

    if ($debut > $fin) {
        return [];
    }

    $sql = <<<'SQL'
        WITH RECURSIVE jours(jour) AS (
            SELECT date(:date_debut)
            UNION ALL
            SELECT date(jour, '+1 day')
            FROM jours
            WHERE jour < date(:date_fin)
        )
        SELECT COALESCE(SUM(r.couverts), 0) AS total_jour
        FROM jours j
        LEFT JOIN reservations r
            ON r.statut = 'confirmee'
           AND j.jour BETWEEN r.date_debut AND r.date_fin
        GROUP BY j.jour
        ORDER BY j.jour
    SQL;

    $st = $this->db->prepare($sql);
    $st->execute([
        'date_debut' => $debut->format("Y-m-d"),
        'date_fin'   => $fin->format("Y-m-d"),
    ]);

    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

public function R4(DateTime $debut, DateTime $fin, int $couvert): bool
{
    if ($debut > $fin || $couvert <= 0) {
        return false;
    }

    $totauxParJour = $this->totalCouvertDelai($debut, $fin);

    foreach ($totauxParJour as $totalJour) {
        if ($totalJour + $couvert > 120) {
            return false;
        }
    }

    return true;
}

}
?>