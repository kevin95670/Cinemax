<?php

namespace App\Repository;

use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Seance;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SeanceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registre)
    {
        parent::__construct($registre, Seance::class);
    }

    // Les séances qui n'ont pas encore commencé, de la plus proche à la plus lointaine.
    // Chaque filtre est facultatif : on ne l'applique que s'il est donné.
    public function lister_a_venir(
        ?Film $film = null,
        ?Cinema $cinema = null,
        ?string $jour = null,           // au format AAAA-MM-JJ
        bool $inclure_retirees = false, // vrai seulement pour le gérant
    ): array {
        $requete = $this->createQueryBuilder('seance')
            ->andWhere('seance.date_heure >= :maintenant')
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->orderBy('seance.date_heure', 'ASC');

        if (! $inclure_retirees) {
            $requete->andWhere('seance.est_retiree = false');
        }
        if ($film !== null) {
            $requete->andWhere('seance.film = :film')->setParameter('film', $film);
        }
        if ($cinema !== null) {
            $requete->andWhere('seance.cinema = :cinema')->setParameter('cinema', $cinema);
        }
        if ($jour !== null) {
            // Toute la journée : de minuit inclus à minuit du lendemain exclu
            $debut = new \DateTimeImmutable($jour . ' 00:00');
            $requete->andWhere('seance.date_heure >= :debut AND seance.date_heure < :fin')
                ->setParameter('debut', $debut)
                ->setParameter('fin', $debut->modify('+1 day'));
        }

        return $requete->getQuery()->getResult();
    }

    // Toutes les séances à venir d'un gérant (retirées comprises), pour son tableau de bord
    public function lister_a_venir_du_gerant(object $gerant): array
    {
        return $this->createQueryBuilder('seance')
            ->join('seance.cinema', 'cinema')
            ->andWhere('cinema.gerant = :gerant')
            ->andWhere('seance.date_heure >= :maintenant')
            ->setParameter('gerant', $gerant)
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->orderBy('seance.date_heure', 'ASC')
            ->getQuery()
            ->getResult();
    }

    // Retire ou remet toutes les séances À VENIR d'un film dans un cinéma.
    // Une seule requête UPDATE pour toutes les séances. Renvoie le nombre de séances changées.
    public function changer_retrait(Cinema $cinema, Film $film, bool $retirees): int
    {
        return $this->createQueryBuilder('seance')
            ->update()
            ->set('seance.est_retiree', ':retirees')
            ->where('seance.cinema = :cinema')
            ->andWhere('seance.film = :film')
            ->andWhere('seance.date_heure >= :maintenant')
            ->setParameter('retirees', $retirees)
            ->setParameter('cinema', $cinema)
            ->setParameter('film', $film)
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->getQuery()
            ->execute();
    }
}