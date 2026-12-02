<?php

namespace App\Controller;

use App\Repository\FilmRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class CatalogueController extends AbstractController
{
    public const PAR_PAGE = 12;

    // GET /api/films/catalogue?page=2&genre=drame&recherche=phare&prochainement=1
    #[Route('/api/films/catalogue', name: 'films_catalogue', methods: ['GET'])]
    public function lister(Request $requete, FilmRepository $depot_films): JsonResponse
    {
        $page = max(1, (int) $requete->query->get('page', 1));
        $genre = $requete->query->getString('genre') ?: null;
        $recherche = trim($requete->query->getString('recherche')) ?: null;
        $prochainement = $requete->query->getBoolean('prochainement');

        $resultat = $depot_films->paginer($genre, $recherche, $page, self::PAR_PAGE, $prochainement);

        return $this->json([
            'films' => $resultat['films'],
            'page' => $page,
            'par_page' => self::PAR_PAGE,
            'total' => $resultat['total'],
            'nombre_pages' => max(1, (int) ceil($resultat['total'] / self::PAR_PAGE)),
        ], 200, [], ['groups' => ['lecture']]);
    }
}