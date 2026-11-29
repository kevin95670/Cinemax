<?php

namespace App\Requete;

use Symfony\Component\Validator\Constraints as Assert;

// Les données attendues pour enregistrer sa position (« Près de moi »).
class PositionRequete
{
    #[Assert\NotNull(message: 'La latitude est obligatoire.')]
    #[Assert\Range(min: -90, max: 90, notInRangeMessage: 'La latitude doit être entre -90 et 90.')]
    public ?float $latitude = null;

    #[Assert\NotNull(message: 'La longitude est obligatoire.')]
    #[Assert\Range(min: -180, max: 180, notInRangeMessage: 'La longitude doit être entre -180 et 180.')]
    public ?float $longitude = null;

    // Facultative : le nom de la ville, juste pour l'afficher
    #[Assert\Length(max: 100, maxMessage: 'La ville est trop longue.')]
    public ?string $ville = null;
}