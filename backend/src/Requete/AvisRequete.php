<?php

namespace App\Requete;

use App\Entity\Avis;
use Symfony\Component\Validator\Constraints as Assert;

class AvisRequete
{
    #[Assert\Range(
        min: Avis::NOTE_MIN,
        max: Avis::NOTE_MAX,
        notInRangeMessage: 'La note doit être comprise entre 1 et 5.',
    )]
    public int $note = 0;

    #[Assert\Length(max: Avis::COMMENTAIRE_MAX, maxMessage: 'Le commentaire ne doit pas dépasser 1000 caractères.')]
    public ?string $commentaire = null;
}