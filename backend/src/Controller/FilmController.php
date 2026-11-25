<?php

namespace App\Controller;

use App\Repository\FilmRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

// Dans Collectif, les routes étaient listées dans routes/api.php.
// Avec Symfony, la route s'écrit juste au-dessus de la fonction.
class FilmController extends AbstractController
{
    // GET /api/films  ou  GET /api/films?genre=drame
    #[Route('/api/films', name: 'films_lister', methods: ['GET'])]
    public function lister(Request $requete, FilmRepository $depot_films): JsonResponse
    {
        $films = $depot_films->lister($requete->query->get('genre'));

        // $this->json transforme les entités en JSON.
        return $this->json($films);
    }
}