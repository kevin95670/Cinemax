<?php

namespace App\Controller;

use App\Repository\FilmRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class FilmController extends AbstractController
{
    // GET /api/films?genre=drame&recherche=phare
    #[Route('/api/films', name: 'films_lister', methods: ['GET'])]
    public function lister(Request $requete, FilmRepository $depot_films): JsonResponse
    {
        $films = $depot_films->lister($requete->query->get('genre'), $requete->query->get('recherche'));

        return $this->json($films, 200, [], ['groups' => ['lecture']]);
    }
}