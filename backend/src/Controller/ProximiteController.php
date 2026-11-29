<?php

namespace App\Controller;

use App\Service\RechercheCinemasProches;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class ProximiteController extends AbstractController
{
    // GET /api/cinemas-proches?latitude=48.85&longitude=2.37&rayon=25
    // (le chemin n'est pas /api/cinemas/proches : il serait pris pour /api/cinemas/{id})
    #[Route('/api/cinemas-proches', name: 'cinemas_proches', methods: ['GET'])]
    public function lister(Request $requete, RechercheCinemasProches $recherche): JsonResponse
    {
        $latitude = $requete->query->get('latitude');
        $longitude = $requete->query->get('longitude');
        $rayon = $requete->query->get('rayon', RechercheCinemasProches::RAYON_PAR_DEFAUT);

        // Validation à la main (ce sont des paramètres d'adresse, pas un corps JSON) ;
        // même format d'erreur 422 que partout ailleurs.
        $erreurs = [];
        if (! is_numeric($latitude) || $latitude < -90 || $latitude > 90) {
            $erreurs['latitude'] = ['La latitude doit être un nombre entre -90 et 90.'];
        }
        if (! is_numeric($longitude) || $longitude < -180 || $longitude > 180) {
            $erreurs['longitude'] = ['La longitude doit être un nombre entre -180 et 180.'];
        }
        if (! is_numeric($rayon) || ! in_array((int) $rayon, RechercheCinemasProches::LISTE_DES_RAYONS, true)) {
            $erreurs['rayon'] = ['Le rayon doit valoir ' . implode(', ', RechercheCinemasProches::LISTE_DES_RAYONS) . ' km.'];
        }

        if ($erreurs !== []) {
            return $this->json(['message' => 'Les données envoyées ne sont pas valides.', 'errors' => $erreurs], 422);
        }

        $cinemas = $recherche->trouver((float) $latitude, (float) $longitude, (int) $rayon);

        return $this->json($cinemas, 200, [], ['groups' => ['lecture']]);
    }
}