<?php

namespace App\Repository;

use App\Entity\ReinitialisationMotDePasse;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ReinitialisationMotDePasseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registre)
    {
        parent::__construct($registre, ReinitialisationMotDePasse::class);
    }

    // Tous les liens en attente d'une personne
    public function supprimer_de(Utilisateur $utilisateur): void
    {
        $this->createQueryBuilder('reinitialisation')
            ->delete()
            ->where('reinitialisation.utilisateur = :utilisateur')
            ->setParameter('utilisateur', $utilisateur)
            ->getQuery()
            ->execute();
    }

    // Le lien correspondant à cette empreinte, s'il n'est pas expiré
    public function trouver_valide(string $jeton_hache): ?ReinitialisationMotDePasse
    {
        return $this->createQueryBuilder('reinitialisation')
            ->andWhere('reinitialisation.jeton_hache = :jeton')
            ->andWhere('reinitialisation.expire_le > :maintenant')
            ->setParameter('jeton', $jeton_hache)
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->getQuery()
            ->getOneOrNullResult();
    }
}