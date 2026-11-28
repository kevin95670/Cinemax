<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registre)
    {
        parent::__construct($registre, Reservation::class);
    }

    // Les réservations d'un spectateur, les plus récentes d'abord
    public function lister_du_spectateur(Utilisateur $spectateur): array
    {
        return $this->findBy(['utilisateur' => $spectateur], ['id' => 'DESC']);
    }

    // Les réservations des séances à venir dans les cinémas d'un gérant (annulées comprises)
    public function lister_a_venir_du_gerant(Utilisateur $gerant): array
    {
        return $this->createQueryBuilder('reservation')
            ->join('reservation.seance', 'seance')
            ->join('seance.cinema', 'cinema')
            ->andWhere('cinema.gerant = :gerant')
            ->andWhere('seance.date_heure >= :maintenant')
            ->setParameter('gerant', $gerant)
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->orderBy('seance.date_heure', 'ASC')
            ->addOrderBy('reservation.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}