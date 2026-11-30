<?php

namespace App\Requete;

use App\Service\RechercheCinemasProches;
use Symfony\Component\Validator\Constraints as Assert;

// Les données attendues pour créer une alerte de sortie.
class AlerteFilmRequete
{
    #[Assert\NotNull(message: 'La latitude est obligatoire.')]
    #[Assert\Range(min: -90, max: 90, notInRangeMessage: 'La latitude doit être entre -90 et 90.')]
    public ?float $latitude = null;

    #[Assert\NotNull(message: 'La longitude est obligatoire.')]
    #[Assert\Range(min: -180, max: 180, notInRangeMessage: 'La longitude doit être entre -180 et 180.')]
    public ?float $longitude = null;

    // Les mêmes rayons que la recherche de cinémas : 10, 25, 50 ou 100 km
    #[Assert\Choice(choices: RechercheCinemasProches::LISTE_DES_RAYONS, message: 'Le rayon doit valoir 10, 25, 50 ou 100 km.')]
    public int $rayon_km = RechercheCinemasProches::RAYON_PAR_DEFAUT;
}