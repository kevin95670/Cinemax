<?php

namespace App\Controller;

use App\Entity\AlerteFilm;
use App\Entity\Film;
use App\Entity\Utilisateur;
use App\Repository\AlerteFilmRepository;
use App\Requete\AlerteFilmRequete;
use App\Service\AlertesFilm;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AlerteFilmController extends AbstractController
{
    // Ce que le site a besoin de savoir : y a-t-il une alerte, et quel rayon ? (la position reste privée)
    private function decrire(?AlerteFilm $alerte): array
    {
        return ['actif' => $alerte !== null, 'rayon_km' => $alerte?->rayon_km];
    }

    // GET /api/films/12/alerte : ai-je une alerte sur ce film ?
    #[Route('/api/films/{id}/alerte', name: 'alerte_film_lire', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function lire(Film $film, #[CurrentUser] Utilisateur $spectateur, AlerteFilmRepository $depot_alertes): JsonResponse
    {
        return $this->json($this->decrire($depot_alertes->trouver($spectateur, $film)));
    }

    // PUT /api/films/12/alerte : créer l'alerte (ou la mettre à jour)
    #[Route('/api/films/{id}/alerte', name: 'alerte_film_enregistrer', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function enregistrer(
        Film $film,
        #[MapRequestPayload] AlerteFilmRequete $donnees,
        #[CurrentUser] Utilisateur $spectateur,
        AlertesFilm $alertes,
    ): JsonResponse {
        $alerte = $alertes->enregistrer($spectateur, $film, $donnees->latitude, $donnees->longitude, $donnees->rayon_km);

        return $this->json($this->decrire($alerte));
    }

    // DELETE /api/films/12/alerte : annuler l'alerte
    #[Route('/api/films/{id}/alerte', name: 'alerte_film_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function supprimer(Film $film, #[CurrentUser] Utilisateur $spectateur, AlertesFilm $alertes): JsonResponse
    {
        $alertes->supprimer($spectateur, $film);

        return $this->json($this->decrire(null));
    }
}