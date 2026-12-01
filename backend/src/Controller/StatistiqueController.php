<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\CinemaRepository;
use App\Security\Voter\CinemaVoter;
use App\Service\StatistiquesGerant;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class StatistiqueController extends AbstractController
{
    // GET /api/mon-cinema/statistiques?periode=30&cinema_id=2
    // periode : 7, 30 ou 90 jours (30 par défaut). cinema_id : facultatif, sinon tous les cinémas du gérant.
    #[Route('/api/mon-cinema/statistiques', name: 'statistiques_du_gerant', methods: ['GET'])]
    #[IsGranted('ROLE_GERANT')]
    public function lire(
        Request $requete,
        #[CurrentUser] Utilisateur $gerant,
        CinemaRepository $depot_cinemas,
        StatistiquesGerant $statistiques,
    ): JsonResponse {
        $periode = (int) $requete->query->get('periode', 30);
        if (! in_array($periode, StatistiquesGerant::LISTE_DES_PERIODES, true)) {
            return $this->json(['message' => 'La période doit valoir 7, 30 ou 90 jours.'], 400);
        }

        $cinema = null;
        $cinema_id = $requete->query->get('cinema_id');
        if ($cinema_id !== null && $cinema_id !== '') {
            $cinema = $depot_cinemas->find((int) $cinema_id);
            if ($cinema === null) {
                return $this->json(['message' => "Ce cinéma n'existe pas."], 404);
            }
            // Seulement ses propres cinémas (403 sinon)
            $this->denyAccessUnlessGranted(CinemaVoter::MODIFIER, $cinema);
        }

        return $this->json($statistiques->calculer($gerant, $cinema, $periode));
    }
}