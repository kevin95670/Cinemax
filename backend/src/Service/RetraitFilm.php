<?php

namespace App\Service;

use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Notification;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;

class RetraitFilm
{
    public function __construct(
        private EntityManagerInterface $gestionnaire,
        private Notificateur $notificateur,
    ) {
    }

    // À appeler quand un gérant clique « Ne plus jouer ce film ».
    // Les réservations ne sont PAS annulées : le gérant décide de ce qu'il en fait, et la personne est prévenue.
    // Renvoie le nombre de personnes prévenues.
    public function prevenir_spectateurs(Cinema $cinema, Film $film): int
    {
        $reservations = $this->gestionnaire->createQueryBuilder()
            ->select('reservation', 'seance')
            ->from(Reservation::class, 'reservation')
            ->join('reservation.seance', 'seance')
            ->where('seance.cinema = :cinema')
            ->andWhere('seance.film = :film')
            ->andWhere('seance.date_heure >= :maintenant')
            ->andWhere('reservation.est_annulee = false')
            ->setParameter('cinema', $cinema)
            ->setParameter('film', $film)
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->orderBy('seance.date_heure', 'ASC')
            ->getQuery()
            ->getResult();

        // Regroupement par personne : { id_utilisateur : { utilisateur, codes } }
        $par_personne = [];
        foreach ($reservations as $reservation) {
            // Réservation d'un compte supprimé : personne à prévenir
            if ($reservation->utilisateur === null) {
                continue;
            }

            $par_personne[$reservation->utilisateur->id]['utilisateur'] = $reservation->utilisateur;
            $par_personne[$reservation->utilisateur->id]['codes'][] = $reservation->code;
        }

        foreach ($par_personne as $personne) {
            $codes = implode(', ', $personne['codes']);
            $conservation = count($personne['codes']) > 1
                ? "Vos réservations $codes sont conservées"
                : "Votre réservation $codes est conservée";

            $this->notificateur->notifier(
                $personne['utilisateur'],
                Notification::TYPE_FILM_RETIRE,
                'film retiré de la programmation',
                sprintf(
                    'Le cinéma %s ne joue plus « %s ». %s : contactez le cinéma ou annulez-la depuis « Mes réservations ».',
                    $cinema->nom,
                    $film->titre,
                    $conservation,
                ),
                '/mes-reservations',
            );
        }

        return count($par_personne);
    }
}