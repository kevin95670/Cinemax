<?php

namespace App\Repository;

use App\Entity\Film;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class FilmRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registre)
    {
        parent::__construct($registre, Film::class);
    }

    // Les films, filtrés si on le demande : par genre et/ou par morceau de titre.
    public function lister(?string $genre = null, ?string $recherche = null): array
    {
        $requete = $this->createQueryBuilder('film')->orderBy('film.id', 'ASC');

        if ($genre) {
            $requete->andWhere('film.genre = :genre')->setParameter('genre', $genre);
        }

        if ($recherche !== null && $recherche !== '') {
            // LIKE avec % autour : "amb" trouve "Nuit d'Ambre". addcslashes neutralise les % et _
            // tapés par la personne, sinon ils agiraient comme des jokers.
            $requete
                ->andWhere('film.titre LIKE :recherche')
                ->setParameter('recherche', '%' . addcslashes($recherche, '%_\\') . '%');
        }

        return $requete->getQuery()->getResult();
    }
}