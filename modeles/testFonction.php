<?php
namespace App\Models;

use PDO;

class ReservationModels
{
    public function __construct(private PDO $db) {}

function R2(DateTimeImmutable $jour, DateTimeImmutable $debut): bool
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

public function totalCouvertDelai(DateTimeImmutable $dateDebut, DateTimeImmutable $dateFin): array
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
        'date_debut' => $debut,
        'date_fin'   => $fin,
    ]);

    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

public function R4(DateTimeImmutable $debut, DateTimeImmutable $fin, int $couvert): bool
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
