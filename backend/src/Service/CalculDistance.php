<?php

namespace App\Service;

// La distance entre deux points GPS, "à vol d'oiseau", par la formule de Haversine.
// Pas de base de données ici : une fonction pure, facile à tester.
class CalculDistance
{
    private const RAYON_DE_LA_TERRE_KM = 6371.0;

    public static function en_kilometres(float $latitude_1, float $longitude_1, float $latitude_2, float $longitude_2): float
    {
        $phi_1 = deg2rad($latitude_1);
        $phi_2 = deg2rad($latitude_2);
        $ecart_phi = $phi_2 - $phi_1;
        $ecart_lambda = deg2rad($longitude_2 - $longitude_1);

        // Haversine : on tient compte de la courbure de la Terre. Un simple
        // Pythagore sur les degrés serait faux (un degré de longitude est plus court
        // à Paris qu'à l'équateur).
        $h = sin($ecart_phi / 2) ** 2 + cos($phi_1) * cos($phi_2) * sin($ecart_lambda / 2) ** 2;

        return 2 * self::RAYON_DE_LA_TERRE_KM * asin(sqrt($h));
    }
}