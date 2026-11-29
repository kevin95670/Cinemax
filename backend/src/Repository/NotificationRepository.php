<?php

namespace App\Repository;

use App\Entity\Notification;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registre)
    {
        parent::__construct($registre, Notification::class);
    }

    // Les plus récentes d'abord (l'id augmente avec le temps : plus fiable que la date à la seconde près)
    public function lister_recentes(Utilisateur $destinataire, int $limite = 20): array
    {
        return $this->findBy(['utilisateur' => $destinataire], ['id' => 'DESC'], $limite);
    }

    public function compter_non_lues(Utilisateur $destinataire): int
    {
        return $this->count(['utilisateur' => $destinataire, 'est_lue' => false]);
    }

    // Une seule requête UPDATE, au lieu de charger puis modifier chaque notification
    public function marquer_toutes_lues(Utilisateur $destinataire): void
    {
        $this->createQueryBuilder('notification')
            ->update()
            ->set('notification.est_lue', ':vrai')
            ->where('notification.utilisateur = :destinataire')
            ->andWhere('notification.est_lue = :faux')
            ->setParameter('vrai', true)
            ->setParameter('faux', false)
            ->setParameter('destinataire', $destinataire)
            ->getQuery()
            ->execute();
    }
}