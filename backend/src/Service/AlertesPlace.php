<?php

namespace App\Service;

use App\Entity\AlertePlace;
use App\Entity\Notification;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Repository\AlertePlaceRepository;
use Doctrine\ORM\EntityManagerInterface;

class AlertesPlace
{
    public function __construct(
        private EntityManagerInterface $gestionnaire,
        private AlertePlaceRepository $depot_alertes,
        private Notificateur $notificateur,
    ) {
    }

    public function enregistrer(Utilisateur $spectateur, Seance $seance): AlertePlace
    {
        $alerte = $this->depot_alertes->trouver($spectateur, $seance) ?? new AlertePlace();
        $alerte->utilisateur = $spectateur;
        $alerte->seance = $seance;

        $this->gestionnaire->persist($alerte);
        $this->gestionnaire->flush();

        return $alerte;
    }

    public function supprimer(Utilisateur $spectateur, Seance $seance): void
    {
        $alerte = $this->depot_alertes->trouver($spectateur, $seance);

        if ($alerte !== null) {
            $this->gestionnaire->remove($alerte);
            $this->gestionnaire->flush();
        }
    }

    // À appeler après une annulation de réservation.
    // S'il y a de nouveau des places libres, on prévient les personnes en attente (les plus anciennes d'abord),
    // à raison d'une personne par place libre : inutile de prévenir 10 personnes pour 1 seule place.
    // Renvoie le nombre de personnes prévenues.
    public function prevenir(Seance $seance): int
    {
        $places_libres = $seance->nombre_places - $seance->places_reservees;
                if ($places_libres <= 0 || $seance->est_retiree || $seance->date_heure <= new \DateTimeImmutable()) {
            return 0;
        }

        $prevenues = 0;

        foreach ($this->depot_alertes->lister_de_la_seance($seance) as $alerte) {
            if ($prevenues >= $places_libres) {
                break;
            }

            // On supprime l'alerte AVANT de prévenir : jamais deux fois la même personne
            $spectateur = $alerte->utilisateur;
            $this->gestionnaire->remove($alerte);
            $this->gestionnaire->flush();

            $this->notificateur->notifier(
                $spectateur,
                Notification::TYPE_PLACE_LIBEREE,
                'une place s\'est libérée',
                sprintf(
                    'Une place s\'est libérée pour « %s » le %s à %s (%s). Réservez vite !',
                    $seance->film->titre,
                    $seance->date_heure->format('d/m'),
                    $seance->date_heure->format('H\hi'),
                    $seance->cinema->nom,
                ),
                '/films/' . $seance->film->id,
            );

            $prevenues++;
        }

        return $prevenues;
    }
}