<?php

namespace App\Repository;

use App\Entity\Favori;
use App\Entity\Film;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class FavoriRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registre)
    {
        parent::__construct($registre, Favori::class);
    }

    public function trouver(Utilisateur $spectateur, Film $film): ?Favori
    {
        return $this->findOneBy(['utilisateur' => $spectateur, 'film' => $film]);
    }

    // Les films favoris d'une personne, le dernier ajouté en premier
    public function lister_les_films_de(Utilisateur $spectateur): array
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->select('film')
            ->from(Film::class, 'film')
            ->join(Favori::class, 'favori', 'WITH', 'favori.film = film')
            ->where('favori.utilisateur = :spectateur')
            ->setParameter('spectateur', $spectateur)
            ->orderBy('favori.cree_le', 'DESC')
            ->addOrderBy('favori.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}