<?php

namespace App\Repository;

use App\Entity\Film;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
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
        $this->filtrer($requete, $genre, $recherche);

        return $requete->getQuery()->getResult();
    }

    // Une page de films. Renvoie les films de la page et le nombre total de films trouvés.
    // Par défaut : tous les films, triés par titre.
    // $prochainement : seulement les films pas encore sortis, triés par date de sortie.
    public function paginer(?string $genre, ?string $recherche, int $page, int $par_page, bool $prochainement = false): array
    {
        $requete = $this->createQueryBuilder('film');

        if ($prochainement) {
            $requete
                ->andWhere('film.date_sortie > :aujourdhui')
                ->setParameter('aujourdhui', new \DateTimeImmutable('today'), Types::DATE_IMMUTABLE)
                ->orderBy('film.date_sortie', 'ASC')
                ->addOrderBy('film.titre', 'ASC');
        } else {
            $requete->orderBy('film.titre', 'ASC');
        }
        $requete->addOrderBy('film.id', 'ASC');

        $this->filtrer($requete, $genre, $recherche);

        $total = (int) (clone $requete)
            ->select('COUNT(film.id)')
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult();

        $films = $requete
            ->setFirstResult(($page - 1) * $par_page)
            ->setMaxResults($par_page)
            ->getQuery()
            ->getResult();

        return ['films' => $films, 'total' => $total];
    }

    private function filtrer(QueryBuilder $requete, ?string $genre, ?string $recherche): void
    {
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
    }
}