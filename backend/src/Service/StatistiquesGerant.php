<?php

namespace App\Service;

use App\Entity\Cinema;
use App\Entity\Reservation;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

// Les chiffres du tableau de bord d'un gérant : remplissage, présence, annulations.
class StatistiquesGerant
{
    public const LISTE_DES_PERIODES = [7, 30, 90];
    public const JOURS_A_VENIR = 7;

    public function __construct(private EntityManagerInterface $gestionnaire)
    {
    }

    // $cinema : un seul cinéma, ou null pour tous les cinémas du gérant.
    // $jours : la période passée à analyser (les séances des $jours derniers jours).
    public function calculer(Utilisateur $gerant, ?Cinema $cinema, int $jours): array
    {
        $maintenant = new \DateTimeImmutable();

        $passe = $this->resumer($gerant, $cinema, $maintenant->modify("-{$jours} days"), $maintenant);
        $presences = $this->compter_presences_et_annulations($gerant, $cinema, $maintenant->modify("-{$jours} days"), $maintenant);

        $passe['venues'] = $presences['venues'];
        // Le taux de présence : parmi les places réservées, combien de personnes sont venues
        $passe['taux_presence'] = $this->taux($presences['venues'], $passe['reservees']);
        $passe['annulations'] = $presences['annulations'];

        return [
            'periode_jours' => $jours,
            'passe' => $passe,
            'a_venir' => $this->resumer($gerant, $cinema, $maintenant, $maintenant->modify('+' . self::JOURS_A_VENIR . ' days')),
        ];
    }

    // Les séances entre $debut (inclus) et $fin (exclu), totalisées puis détaillées par film
    private function resumer(Utilisateur $gerant, ?Cinema $cinema, \DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        $requete = $this->gestionnaire->createQueryBuilder()
            ->select('film.id AS film_id', 'film.titre AS titre', 'COUNT(seance.id) AS seances', 'SUM(seance.nombre_places) AS places', 'SUM(seance.places_reservees) AS reservees')
            ->from(Seance::class, 'seance')
            ->join('seance.film', 'film')
            ->join('seance.cinema', 'cinema')
            ->groupBy('film.id', 'film.titre')
            ->orderBy('reservees', 'DESC')
            ->addOrderBy('film.titre', 'ASC');
        $this->filtrer($requete, $gerant, $cinema, $debut, $fin);

        $par_film = [];
        $total = ['seances' => 0, 'places' => 0, 'reservees' => 0];

        foreach ($requete->getQuery()->getArrayResult() as $ligne) {
            $seances = (int) $ligne['seances'];
            $places = (int) $ligne['places'];
            $reservees = (int) $ligne['reservees'];

            $par_film[] = [
                'film_id' => $ligne['film_id'],
                'titre' => $ligne['titre'],
                'seances' => $seances,
                'places' => $places,
                'reservees' => $reservees,
                'taux_remplissage' => $this->taux($reservees, $places),
            ];

            $total['seances'] += $seances;
            $total['places'] += $places;
            $total['reservees'] += $reservees;
        }

        return $total + [
            'taux_remplissage' => $this->taux($total['reservees'], $total['places']),
            'par_film' => $par_film,
        ];
    }

    // Les places de personnes venues (pointées) et le nombre de réservations annulées, sur la période
    private function compter_presences_et_annulations(Utilisateur $gerant, ?Cinema $cinema, \DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        $requete = $this->gestionnaire->createQueryBuilder()
            ->select(
                'COALESCE(SUM(CASE WHEN reservation.est_venue = true THEN reservation.nombre_places ELSE 0 END), 0) AS venues',
                'COALESCE(SUM(CASE WHEN reservation.est_annulee = true THEN 1 ELSE 0 END), 0) AS annulations',
            )
            ->from(Reservation::class, 'reservation')
            ->join('reservation.seance', 'seance')
            ->join('seance.cinema', 'cinema');
        $this->filtrer($requete, $gerant, $cinema, $debut, $fin);

        $ligne = $requete->getQuery()->getSingleResult();

        return ['venues' => (int) $ligne['venues'], 'annulations' => (int) $ligne['annulations']];
    }

    // Les filtres communs : les cinémas du gérant, séances non retirées, dans la période.
    // Suppose que la requête a déjà les alias « seance » et « cinema ».
    private function filtrer(QueryBuilder $requete, Utilisateur $gerant, ?Cinema $cinema, \DateTimeImmutable $debut, \DateTimeImmutable $fin): void
    {
        $requete
            ->andWhere('cinema.gerant = :gerant')
            ->andWhere('seance.est_retiree = false')
            ->andWhere('seance.date_heure >= :debut AND seance.date_heure < :fin')
            ->setParameter('gerant', $gerant)
            ->setParameter('debut', $debut)
            ->setParameter('fin', $fin);

        if ($cinema !== null) {
            $requete->andWhere('seance.cinema = :cinema')->setParameter('cinema', $cinema);
        }
    }

    // Un pourcentage arrondi à une décimale, ou null s'il n'y a rien à comparer
    private function taux(int $partie, int $total): ?float
    {
        return $total > 0 ? round($partie / $total * 100, 1) : null;
    }
}