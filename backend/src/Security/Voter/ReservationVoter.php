<?php

namespace App\Security\Voter;

use App\Entity\Reservation;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ReservationVoter extends Voter
{
    public const ANNULER = 'ANNULER_RESERVATION';

    protected function supports(string $attribut, mixed $sujet): bool
    {
        return $attribut === self::ANNULER && $sujet instanceof Reservation;
    }

    // Peuvent annuler : la personne qui a réservé, ou le gérant du cinéma de la séance.
    // (La règle « une heure avant » est vérifiée dans le contrôleur, car elle ne s'applique
    // qu'au spectateur.)
    protected function voteOnAttribute(string $attribut, mixed $reservation, TokenInterface $jeton): bool
    {
        $utilisateur = $jeton->getUser();

        if (! $utilisateur instanceof Utilisateur) {
            return false;
        }

        $est_le_spectateur = $reservation->utilisateur?->id === $utilisateur->id;
        $est_le_gerant = $reservation->seance->cinema->gerant?->id === $utilisateur->id;

        return $est_le_spectateur || $est_le_gerant;
    }
}