<?php

namespace App\Repository;

use App\Entity\Avis;
use App\Entity\Film;
use App\Entity\Reservation;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class AvisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registre)
    {
        parent::__construct($registre, Avis::class);
    }

    public function trouver(Utilisateur $spectateur, Film $film): ?Avis
    {
        return $this->findOneBy(['utilisateur' => $spectateur, 'film' => $film]);
    }

    // Les avis d'un film, les plus récents d'abord. Les avis masqués seulement si on le demande (gérants).
    public function lister_du_film(Film $film, bool $avec_masques): array
    {
        $requete = $this->createQueryBuilder('avis')
            ->select('avis', 'utilisateur')
            ->join('avis.utilisateur', 'utilisateur')
            ->where('avis.film = :film')
            ->setParameter('film', $film)
            ->orderBy('avis.cree_le', 'DESC')
            ->addOrderBy('avis.id', 'DESC');

        if (! $avec_masques) {
            $requete->andWhere('avis.est_masque = false');
        }

        return $requete->getQuery()->getResult();
    }

    // La moyenne (une décimale) et le nombre d'avis visibles. Moyenne null s'il n'y a aucun avis.
    public function resumer(Film $film): array
    {
        $ligne = $this->createQueryBuilder('avis')
            ->select('AVG(avis.note) AS moyenne', 'COUNT(avis.id) AS nombre')
            ->where('avis.film = :film')
            ->andWhere('avis.est_masque = false')
            ->setParameter('film', $film)
            ->getQuery()
            ->getSingleResult();

        $nombre = (int) $ligne['nombre'];

        return ['moyenne' => $nombre > 0 ? round((float) $ligne['moyenne'], 1) : null, 'nombre' => $nombre];
    }

    // Le spectateur a-t-il vu le film ? Une réservation non annulée sur une séance de ce film déjà passée.
    public function a_vu_le_film(Utilisateur $spectateur, Film $film): bool
    {
        $nombre = $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(reservation.id)')
            ->from(Reservation::class, 'reservation')
            ->join('reservation.seance', 'seance')
            ->where('reservation.utilisateur = :spectateur')
            ->andWhere('seance.film = :film')
            ->andWhere('reservation.est_annulee = false')
            ->andWhere('seance.date_heure < :maintenant')
            ->setParameter('spectateur', $spectateur)
            ->setParameter('film', $film)
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $nombre > 0;
    }

    // Le gérant a-t-il (ou a-t-il eu) des séances de ce film dans l'un de ses cinémas ? Il peut alors modérer ses avis.
    public function gerant_programme_le_film(Utilisateur $gerant, Film $film): bool
    {
        $nombre = $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(seance.id)')
            ->from(Seance::class, 'seance')
            ->join('seance.cinema', 'cinema')
            ->where('cinema.gerant = :gerant')
            ->andWhere('seance.film = :film')
            ->setParameter('gerant', $gerant)
            ->setParameter('film', $film)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $nombre > 0;
    }
}