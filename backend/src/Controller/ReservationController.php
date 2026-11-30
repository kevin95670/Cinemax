<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\Reservation;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Repository\ReservationRepository;
use App\Requete\ReservationRequete;
use App\Security\Voter\ReservationVoter;
use App\Service\AlertesPlace;
use App\Service\Notificateur;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ReservationController extends AbstractController
{
    // POST /api/seances/15/reservations : un spectateur réserve des places
    #[Route('/api/seances/{id}/reservations', name: 'reservations_reserver', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function reserver(
        Seance $seance,
        #[MapRequestPayload] ReservationRequete $donnees,
        #[CurrentUser] Utilisateur $spectateur,
        ReservationRepository $depot_reservations,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        // wrapInTransaction : tout ce qui est dans la fonction réussit ensemble ou est annulé ensemble.
        // La fonction renvoie la Reservation, ou un texte si la réservation est impossible.
        $resultat = $gestionnaire->wrapInTransaction(function () use ($gestionnaire, $seance, $donnees, $spectateur, $depot_reservations) {
            // LE VERROU : on relit la séance en la bloquant (SELECT ... FOR UPDATE). Une autre personne
            // qui réserve la même séance attend ici que celle-ci ait fini. Sans verrou, deux personnes
            // pourraient lire "1 place restante" en même temps et la réserver toutes les deux.
            // refresh : on relit AUSSI les données, car celles chargées avant le verrou peuvent être périmées.
            $gestionnaire->refresh($seance, LockMode::PESSIMISTIC_WRITE);

            if ($seance->est_retiree || $seance->date_heure <= new \DateTimeImmutable()) {
                return "Cette séance n'est plus disponible.";
            }

            $restantes = $seance->getPlacesRestantes();
            if ($donnees->nombre_places > $restantes) {
                return $restantes === 0
                    ? 'Cette séance est complète.'
                    : "Il ne reste que {$restantes} place(s) sur cette séance.";
            }

            // Un code unique : on en tire un autre tant qu'il existe déjà
            do {
                $code = Reservation::generer_code();
            } while ($depot_reservations->findOneBy(['code' => $code]) !== null);

            $reservation = new Reservation();
            $reservation->utilisateur = $spectateur;
            $reservation->seance = $seance;
            $reservation->nombre_places = $donnees->nombre_places;
            $reservation->code = $code;

            $seance->places_reservees += $donnees->nombre_places;

            $gestionnaire->persist($reservation);
            $gestionnaire->flush();

            return $reservation;
        });

        // 409 Conflict : la demande est valide, mais impossible dans l'état actuel (plus de place)
        if (is_string($resultat)) {
            return $this->json(['message' => $resultat], 409);
        }

        return $this->json($resultat, 201, [], ['groups' => ['lecture']]);
    }

    // GET /api/mes-reservations : les réservations du spectateur connecté
    #[Route('/api/mes-reservations', name: 'reservations_lister', methods: ['GET'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function lister(#[CurrentUser] Utilisateur $spectateur, ReservationRepository $depot_reservations): JsonResponse
    {
        return $this->json($depot_reservations->lister_du_spectateur($spectateur), 200, [], ['groups' => ['lecture']]);
    }

    // GET /api/mon-cinema/reservations : ce que le gérant voit des réservations de ses séances à venir.
    // On construit la réponse à la main : le gérant voit le NOM du spectateur, jamais son e-mail.
    #[Route('/api/mon-cinema/reservations', name: 'reservations_du_gerant', methods: ['GET'])]
    #[IsGranted('ROLE_GERANT')]
    public function lister_pour_gerant(#[CurrentUser] Utilisateur $gerant, ReservationRepository $depot_reservations): JsonResponse
    {
        $reservations = array_map(fn (Reservation $reservation) => [
            'id' => $reservation->id,
            'code' => $reservation->code,
            'nombre_places' => $reservation->nombre_places,
            'est_annulee' => $reservation->est_annulee,
            'spectateur' => $reservation->utilisateur->nom,
            'seance' => [
                'id' => $reservation->seance->id,
                'cinema_id' => $reservation->seance->cinema->id,
                'film' => $reservation->seance->film->titre,
                'salle' => $reservation->seance->salle,
                'version' => $reservation->seance->version,
                'date_heure' => $reservation->seance->date_heure->format(\DATE_ATOM),
                'nombre_places' => $reservation->seance->nombre_places,
                'places_reservees' => $reservation->seance->places_reservees,
            ],
        ], $depot_reservations->lister_a_venir_du_gerant($gerant));

        return $this->json($reservations);
    }

    // DELETE /api/reservations/8 : annuler une réservation (le spectateur, ou le gérant du cinéma)
    #[Route('/api/reservations/{id}', name: 'reservations_annuler', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function annuler(
        Reservation $reservation,
        #[CurrentUser] Utilisateur $utilisateur,
        EntityManagerInterface $gestionnaire,
        Notificateur $notificateur,
        AlertesPlace $alertes_place,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ReservationVoter::ANNULER, $reservation);

        $seance = $reservation->seance;
        $est_le_gerant = $seance->cinema->gerant?->id === $utilisateur->id;
        $maintenant = new \DateTimeImmutable();

        if ($reservation->est_annulee) {
            return $this->json(['message' => 'Cette réservation est déjà annulée.'], 409);
        }
        if ($seance->date_heure <= $maintenant) {
            return $this->json(['message' => 'La séance a déjà commencé.'], 409);
        }
        // Le spectateur doit annuler au moins 1 h avant ; le gérant peut toujours annuler.
        if (! $est_le_gerant && $seance->date_heure <= $maintenant->modify('+1 hour')) {
            return $this->json(['message' => "Annulation impossible moins d'une heure avant la séance."], 409);
        }

        $gestionnaire->wrapInTransaction(function () use ($gestionnaire, $reservation, $seance, $maintenant) {
            // Même verrou que pour la réservation : le compteur reste juste
            $gestionnaire->refresh($seance, LockMode::PESSIMISTIC_WRITE);

            $reservation->est_annulee = true;
            $reservation->annulee_le = $maintenant;
            $seance->places_reservees -= $reservation->nombre_places;

            $gestionnaire->flush();
        });

        // C'est le cinéma qui annule : on prévient le spectateur (après la transaction, pour ne pas
        // la rallonger avec l'envoi d'un e-mail). Si c'est le spectateur lui-même, inutile de le prévenir.
        if ($est_le_gerant) {
            $notificateur->notifier(
                $reservation->utilisateur,
                Notification::TYPE_RESERVATION_ANNULEE,
                'réservation annulée par le cinéma',
                sprintf(
                    'Le cinéma %s a annulé votre réservation %s pour « %s » le %s.',
                    $seance->cinema->nom,
                    $reservation->code,
                    $seance->film->titre,
                    $seance->date_heure->format('d/m/Y \à H:i'),
                ),
                '/mes-reservations',
            );
        }

        // Des places se sont libérées : on prévient les personnes qui attendaient sur cette séance
        $alertes_place->prevenir($seance);

        return $this->json($reservation, 200, [], ['groups' => ['lecture']]);
    }
}