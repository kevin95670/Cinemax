<?php

namespace App\Service;

use App\Entity\AlerteFilm;
use App\Entity\AlertePlace;
use App\Entity\Notification;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

// Suppression d'un compte : les réservations à venir sont annulées (les places se libèrent),
// les réservations passées restent mais deviennent anonymes (base : ON DELETE SET NULL).
class SuppressionCompte
{
    public function __construct(
        private EntityManagerInterface $gestionnaire,
        private AlertesPlace $alertes_place,
    ) {
    }

    public function supprimer(Utilisateur $utilisateur): void
    {
        // 1. Ses alertes et ses notifications : d'abord, pour qu'il ne soit pas prévenu
        //    d'une place libérée par sa propre suppression
        foreach ([AlertePlace::class, AlerteFilm::class, Notification::class] as $classe) {
            $this->gestionnaire->createQueryBuilder()
                ->delete($classe, 'element')
                ->where('element.utilisateur = :utilisateur')
                ->setParameter('utilisateur', $utilisateur)
                ->getQuery()
                ->execute();
        }

        // 2. Ses réservations à venir (ni annulées, ni pointées) : on les annule et on libère les places
        $maintenant = new \DateTimeImmutable();
        $reservations = $this->gestionnaire->createQueryBuilder()
            ->select('reservation', 'seance')
            ->from(Reservation::class, 'reservation')
            ->join('reservation.seance', 'seance')
            ->where('reservation.utilisateur = :utilisateur')
            ->andWhere('reservation.est_annulee = false')
            ->andWhere('reservation.est_venue = false')
            ->andWhere('seance.date_heure > :maintenant')
            ->setParameter('utilisateur', $utilisateur)
            ->setParameter('maintenant', $maintenant)
            ->getQuery()
            ->getResult();

        $seances = [];
        foreach ($reservations as $reservation) {
            $seance = $reservation->seance;

            $this->gestionnaire->wrapInTransaction(function () use ($reservation, $seance, $maintenant) {
                // Même verrou que pour une annulation normale : le compteur de places reste juste
                $this->gestionnaire->refresh($seance, LockMode::PESSIMISTIC_WRITE);

                $reservation->est_annulee = true;
                $reservation->annulee_le = $maintenant;
                $seance->places_reservees -= $reservation->nombre_places;

                $this->gestionnaire->flush();
            });

            $seances[$seance->id] = $seance;
        }

        // 3. Le compte lui-même. La base fait le reste : jetons de réinitialisation supprimés,
        //    réservations passées anonymisées, films créés détachés.
        $this->gestionnaire->createQueryBuilder()
            ->delete(Utilisateur::class, 'compte')
            ->where('compte.id = :id')
            ->setParameter('id', $utilisateur->id)
            ->getQuery()
            ->execute();

        // 4. Des places se sont libérées : on prévient les personnes qui attendaient
        foreach ($seances as $seance) {
            $this->alertes_place->prevenir($seance);
        }
    }
}