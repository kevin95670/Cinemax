<?php

namespace App\Repository;

use App\Entity\AlerteFilm;
use App\Entity\Film;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class AlerteFilmRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registre)
    {
        parent::__construct($registre, AlerteFilm::class);
    }

    public function trouver(Utilisateur $spectateur, Film $film): ?AlerteFilm
    {
        return $this->findOneBy(['utilisateur' => $spectateur, 'film' => $film]);
    }

    public function lister_du_film(Film $film): array
    {
        return $this->findBy(['film' => $film]);
    }
}