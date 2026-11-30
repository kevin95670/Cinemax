<?php

namespace App\Repository;

use App\Entity\AlertePlace;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class AlertePlaceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registre)
    {
        parent::__construct($registre, AlertePlace::class);
    }

    public function trouver(Utilisateur $spectateur, Seance $seance): ?AlertePlace
    {
        return $this->findOneBy(['utilisateur' => $spectateur, 'seance' => $seance]);
    }

    // Les plus anciennes d'abord : premier arrivé, premier prévenu
    public function lister_de_la_seance(Seance $seance): array
    {
        return $this->findBy(['seance' => $seance], ['cree_le' => 'ASC', 'id' => 'ASC']);
    }
}