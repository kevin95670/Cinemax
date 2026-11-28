<?php

namespace App\Requete;

use App\Entity\Reservation;
use Symfony\Component\Validator\Constraints as Assert;

// Les données attendues pour réserver : juste le nombre de places.
class ReservationRequete
{
    #[Assert\Range(min: 1, max: Reservation::PLACES_MAX, notInRangeMessage: 'Vous pouvez réserver de 1 à 6 places.')]
    public int $nombre_places = 1;
}