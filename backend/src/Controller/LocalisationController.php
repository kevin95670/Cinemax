<?php

namespace App\Controller;

use App\Service\GeocodageAdresse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class LocalisationController extends AbstractController
{
    // GET /api/localiser-ville?ville=Lyon : les coordonnées d'une ville.
    // Publique : on peut chercher des films près d'une ville sans avoir de compte.
    #[Route('/api/localiser-ville', name: 'localiser_ville', methods: ['GET'])]
    public function localiser(Request $requete, GeocodageAdresse $geocodage): JsonResponse
    {
        $ville = trim((string) $requete->query->get('ville', ''));

        if (mb_strlen($ville) < 2 || mb_strlen($ville) > 100) {
            return $this->json([
                'message' => 'Les données envoyées ne sont pas valides.',
                'errors' => ['ville' => ['Indiquez le nom de votre ville (2 à 100 caractères).']],
            ], 422);
        }

        $resultat = $geocodage->trouver_ville($ville);

        if ($resultat === null) {
            return $this->json(['message' => "Cette ville n'a pas été trouvée."], 404);
        }

        return $this->json($resultat);
    }
}