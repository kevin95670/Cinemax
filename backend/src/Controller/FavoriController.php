<?php

namespace App\Controller;

use App\Entity\Favori;
use App\Entity\Film;
use App\Entity\Utilisateur;
use App\Repository\FavoriRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class FavoriController extends AbstractController
{
    // GET /api/mes-favoris : les films favoris du spectateur connecté
    #[Route('/api/mes-favoris', name: 'favoris_lister', methods: ['GET'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function lister(#[CurrentUser] Utilisateur $spectateur, FavoriRepository $depot_favoris): JsonResponse
    {
        return $this->json($depot_favoris->lister_les_films_de($spectateur), 200, [], ['groups' => ['lecture']]);
    }

    // PUT /api/films/12/favori : ajouter aux favoris (sans effet si déjà fait)
    #[Route('/api/films/{id}/favori', name: 'favoris_ajouter', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function ajouter(
        Film $film,
        #[CurrentUser] Utilisateur $spectateur,
        FavoriRepository $depot_favoris,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        if ($depot_favoris->trouver($spectateur, $film) === null) {
            $favori = new Favori();
            $favori->utilisateur = $spectateur;
            $favori->film = $film;
            $gestionnaire->persist($favori);

            try {
                $gestionnaire->flush();
            } catch (UniqueConstraintViolationException) {
                // Deux clics presque simultanés : l'autre requête vient de l'ajouter, le résultat est le même
            }
        }

        return $this->json(['est_favori' => true]);
    }

    // DELETE /api/films/12/favori : retirer des favoris (sans effet si ce n'est pas un favori)
    #[Route('/api/films/{id}/favori', name: 'favoris_retirer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function retirer(
        Film $film,
        #[CurrentUser] Utilisateur $spectateur,
        FavoriRepository $depot_favoris,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        $favori = $depot_favoris->trouver($spectateur, $film);

        if ($favori !== null) {
            $gestionnaire->remove($favori);
            $gestionnaire->flush();
        }

        return $this->json(['est_favori' => false]);
    }
}