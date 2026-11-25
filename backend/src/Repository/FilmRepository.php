<?php

namespace App\Repository;

use App\Entity\Film;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

// Le "repository" regroupe les requêtes vers la base pour une entité.
// Les recherches de films (par genre, par ville...) viendront ici plus tard.
class FilmRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registre)
    {
        parent::__construct($registre, Film::class);
    }

    // Les films, triés par titre. Si un genre est donné, on ne garde que ce genre.
    // Les requêtes vivent ici (et pas dans le contrôleur) pour pouvoir les réutiliser.
    public function lister(?string $genre = null): array
    {
        $requete = $this->createQueryBuilder('film')->orderBy('film.titre', 'ASC');

        if ($genre !== null && $genre !== '') {
            // setParameter : la valeur est envoyée à part de la requête SQL,
            // ce qui empêche les injections SQL.
            $requete->andWhere('film.genre = :genre')->setParameter('genre', $genre);
        }

        return $requete->getQuery()->getResult();
    }
}