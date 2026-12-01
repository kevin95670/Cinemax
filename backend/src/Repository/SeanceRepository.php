<?php

namespace App\Repository;

use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Seance;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SeanceRepository extends ServiceEntityRepository
{
    // Le temps laissé entre deux séances d'une même salle (nettoyage, entrée du public)
    public const MARGE_MINUTES = 15;

    // Un film dure 600 minutes au maximum (voir FilmRequete) : une séance plus ancienne que ça
    // ne peut pas déborder sur la nôtre. Sert à ne relire que les séances proches.
    private const DUREE_MAXIMUM_MINUTES = 600;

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

    // Y a-t-il déjà une séance dans cette salle qui chevauche le créneau demandé ?
    // Chaque séance occupe : début → début + durée du film + marge. Deux créneaux ne doivent pas se chevaucher.
    // $ignorer_id : la séance qu'on est en train de modifier (elle ne peut pas être en conflit avec elle-même).
    // Renvoie la séance en conflit, ou null si le créneau est libre.
    public function trouver_conflit(Cinema $cinema, string $salle, \DateTimeImmutable $debut, int $duree_minutes, ?int $ignorer_id = null): ?Seance
    {
        $fin = $debut->modify('+' . ($duree_minutes + self::MARGE_MINUTES) . ' minutes');

        $requete = $this->createQueryBuilder('seance')
            ->addSelect('film')
            ->join('seance.film', 'film')
            ->andWhere('seance.cinema = :cinema')
            ->andWhere('LOWER(seance.salle) = :salle')
            ->andWhere('seance.est_retiree = false')
            // Seules les séances qui commencent assez près pour nous toucher
            ->andWhere('seance.date_heure > :plus_tot AND seance.date_heure < :fin')
            ->setParameter('cinema', $cinema)
            ->setParameter('salle', mb_strtolower($salle))
            ->setParameter('plus_tot', $debut->modify('-' . (self::DUREE_MAXIMUM_MINUTES + self::MARGE_MINUTES) . ' minutes'))
            ->setParameter('fin', $fin);

        if ($ignorer_id !== null) {
            $requete->andWhere('seance.id != :ignorer')->setParameter('ignorer', $ignorer_id);
        }

        foreach ($requete->getQuery()->getResult() as $existante) {
            $fin_existante = $existante->date_heure->modify('+' . ($existante->film->duree_minutes + self::MARGE_MINUTES) . ' minutes');

            if ($existante->date_heure < $fin && $debut < $fin_existante) {
                return $existante;
            }
        }

        return null;
    }
}