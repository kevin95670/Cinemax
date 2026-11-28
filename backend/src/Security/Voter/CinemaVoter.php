<?php

namespace App\Security\Voter;

use App\Entity\Cinema;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

// Un Voter répond à la question : "cette personne a-t-elle le droit de ... sur cet objet ?"
// Symfony le trouve tout seul. On l'appelle avec $this->denyAccessUnlessGranted(...).
class CinemaVoter extends Voter
{
    public const MODIFIER = 'MODIFIER_CINEMA';

    // Ce voter ne s'occupe que de l'action MODIFIER_CINEMA sur un objet Cinema
    protected function supports(string $attribut, mixed $sujet): bool
    {
        return $attribut === self::MODIFIER && $sujet instanceof Cinema;
    }

    // Seul le gérant du cinéma peut le modifier
    protected function voteOnAttribute(string $attribut, mixed $cinema, TokenInterface $jeton): bool
    {
        $utilisateur = $jeton->getUser();

        return $utilisateur instanceof Utilisateur && $cinema->gerant?->id === $utilisateur->id;
    }
}