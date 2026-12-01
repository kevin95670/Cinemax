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
    // Le pointage s'ouvre 2 heures avant la séance
    private const POINTAGE_HEURES_AVANT = 2;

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
        $reservations = array_map(
            fn (Reservation $reservation) => $this->decrire_pour_gerant($reservation),
            $depot_reservations->lister_a_venir_du_gerant($gerant),
        );

        return $this->json($reservations);
    }

    // GET /api/mon-cinema/reservations/code/CX-7K4M2 : retrouver une réservation à l'accueil
    #[Route('/api/mon-cinema/reservations/code/{code}', name: 'reservations_par_code', requirements: ['code' => '[A-Za-z0-9\-]+'], methods: ['GET'])]
    #[IsGranted('ROLE_GERANT')]
    public function chercher_par_code(string $code, #[CurrentUser] Utilisateur $gerant, ReservationRepository $depot_reservations): JsonResponse
    {
        $reservation = $depot_reservations->findOneBy(['code' => $this->normaliser_code($code)]);

        // Le code d'un autre cinéma reçoit la même réponse qu'un code inconnu : on ne révèle rien
        if ($reservation === null || ! $this->est_le_gerant_de($reservation, $gerant)) {
            return $this->json(['message' => 'Aucune réservation avec ce code dans vos cinémas.'], 404);
        }

        return $this->json($this->decrire_pour_gerant($reservation));
    }

    // POST /api/reservations/8/venue : pointer la réservation (la personne s'est présentée)
    #[Route('/api/reservations/{id}/venue', name: 'reservations_pointer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function pointer(Reservation $reservation, #[CurrentUser] Utilisateur $gerant, EntityManagerInterface $gestionnaire): JsonResponse
    {
        if (! $this->est_le_gerant_de($reservation, $gerant)) {
            throw $this->createAccessDeniedException();
        }

        if ($reservation->est_annulee) {
            return $this->json(['message' => 'Cette réservation est annulée.'], 409);
        }
        if ($reservation->est_venue) {
            return $this->json(['message' => 'Cette réservation est déjà pointée à ' . $reservation->venue_le->format('H\hi') . '.'], 409);
        }

        $maintenant = new \DateTimeImmutable();
        if ($reservation->seance->date_heure > $maintenant->modify('+' . self::POINTAGE_HEURES_AVANT . ' hours')) {
            return $this->json(['message' => 'Trop tôt : le pointage ouvre ' . self::POINTAGE_HEURES_AVANT . ' heures avant la séance.'], 409);
        }

        $reservation->est_venue = true;
        $reservation->venue_le = $maintenant;
        $gestionnaire->flush();

        return $this->json($this->decrire_pour_gerant($reservation));
    }

    // DELETE /api/reservations/8/venue : corriger une erreur de pointage
    #[Route('/api/reservations/{id}/venue', name: 'reservations_annuler_pointage', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted('ROLE_GERANT')]
    public function annuler_pointage(Reservation $reservation, #[CurrentUser] Utilisateur $gerant, EntityManagerInterface $gestionnaire): JsonResponse
    {
        if (! $this->est_le_gerant_de($reservation, $gerant)) {
            throw $this->createAccessDeniedException();
        }

        $reservation->est_venue = false;
        $reservation->venue_le = null;
        $gestionnaire->flush();

        return $this->json($this->decrire_pour_gerant($reservation));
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
        if ($reservation->est_venue) {
            return $this->json(['message' => 'Cette réservation a déjà été pointée à l\'accueil.'], 409);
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

    private function est_le_gerant_de(Reservation $reservation, Utilisateur $gerant): bool
    {
        return $reservation->seance->cinema->gerant?->id === $gerant->id;
    }

    // "cx-7k4m2", "CX7K4M2" ou "7K4M2" deviennent tous "CX-7K4M2"
    private function normaliser_code(string $code): string
    {
        $code = strtoupper(preg_replace('/\s+/', '', $code));

        // Le préfixe CX (avec ou sans tiret) est facultatif : on garde les 5 caractères du code
        if (preg_match('/^(?:CX-?)?([A-Z0-9]{5})$/', $code, $morceaux)) {
            return 'CX-' . $morceaux[1];
        }

        return $code;
    }

    // Ce que le gérant voit d'une réservation : le NOM du spectateur, jamais son e-mail
    private function decrire_pour_gerant(Reservation $reservation): array
    {
        return [
            'id' => $reservation->id,
            'code' => $reservation->code,
            'nombre_places' => $reservation->nombre_places,
            'est_annulee' => $reservation->est_annulee,
            'est_venue' => $reservation->est_venue,
            'venue_le' => $reservation->venue_le?->format(\DATE_ATOM),
            'spectateur' => $reservation->utilisateur?->nom ?? 'Compte supprimé',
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
        ];
    }
}