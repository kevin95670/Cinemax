<?php

namespace App\Security\Voter;

use App\Entity\Film;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

// Qui a le droit de modifier un film : seulement le gérant qui l'a ajouté.
class FilmVoter extends Voter
{
    public const MODIFIER = 'FILM_MODIFIER';

    protected function supports(string $attribut, mixed $sujet): bool
    {
        return $attribut === self::MODIFIER && $sujet instanceof Film;
    }

    protected function voteOnAttribute(string $attribut, mixed $sujet, TokenInterface $token): bool
    {
        $utilisateur = $token->getUser();

        // Un film de démo n'a pas de créateur : personne ne peut le modifier
        return $utilisateur instanceof Utilisateur && $sujet->cree_par?->id === $utilisateur->id;
    }
}