<?php

namespace App\Service;

use App\Repository\CinemaRepository;

// Trouve les cinémas autour d'un point, du plus proche au plus loin.
class RechercheCinemasProches
{
    public const LISTE_DES_RAYONS = [10, 25, 50, 100];
    public const RAYON_PAR_DEFAUT = 25;

    public function __construct(private CinemaRepository $depot_cinemas)
    {
    }

    public function trouver(float $latitude, float $longitude, int $rayon_km): array
    {
        // Étape 1, dans MySQL : un carré autour du point. 1° de latitude ≈ 111 km ;
        // 1° de longitude est plus court quand on s'éloigne de l'équateur, d'où le cos.
        // Les cinémas sans coordonnées (NULL) sont écartés automatiquement par BETWEEN.
        $ecart_latitude = $rayon_km / 111.0;
        $ecart_longitude = $rayon_km / (111.0 * max(0.01, cos(deg2rad($latitude))));

        $candidats = $this->depot_cinemas->createQueryBuilder('cinema')
            ->andWhere('cinema.latitude BETWEEN :latitude_min AND :latitude_max')
            ->andWhere('cinema.longitude BETWEEN :longitude_min AND :longitude_max')
            ->setParameter('latitude_min', $latitude - $ecart_latitude)
            ->setParameter('latitude_max', $latitude + $ecart_latitude)
            ->setParameter('longitude_min', $longitude - $ecart_longitude)
            ->setParameter('longitude_max', $longitude + $ecart_longitude)
            ->getQuery()
            ->getResult();

        // Étape 2, en PHP : le carré a des coins plus loin que le rayon. On calcule la vraie
        // distance et on ne garde que ceux qui sont dans le cercle.
        $proches = [];
        foreach ($candidats as $cinema) {
            $distance = CalculDistance::en_kilometres($latitude, $longitude, $cinema->latitude, $cinema->longitude);

            if ($distance <= $rayon_km) {
                $cinema->distance_km = round($distance, 1);
                $proches[] = $cinema;
            }
        }

        usort($proches, fn ($a, $b) => $a->distance_km <=> $b->distance_km);

        return $proches;
    }
}