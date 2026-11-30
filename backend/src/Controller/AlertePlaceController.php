<?php

namespace App\Controller;

use App\Entity\AlertePlace;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Repository\AlertePlaceRepository;
use App\Service\AlertesPlace;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AlertePlaceController extends AbstractController
{
    private function decrire(?AlertePlace $alerte): array
    {
        return ['actif' => $alerte !== null];
    }

    // GET /api/seances/15/alerte-place : ai-je une alerte sur cette séance ?
    #[Route('/api/seances/{id}/alerte-place', name: 'alerte_place_lire', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function lire(Seance $seance, #[CurrentUser] Utilisateur $spectateur, AlertePlaceRepository $depot_alertes): JsonResponse
    {
        return $this->json($this->decrire($depot_alertes->trouver($spectateur, $seance)));
    }

    // PUT /api/seances/15/alerte-place : créer l'alerte (seulement sur une séance complète et pas encore commencée)
    #[Route('/api/seances/{id}/alerte-place', name: 'alerte_place_enregistrer', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function enregistrer(Seance $seance, #[CurrentUser] Utilisateur $spectateur, AlertesPlace $alertes): JsonResponse
    {

        if ($seance->est_retiree) {
            return $this->refuser("Cette séance n'est plus programmée.");
        }

        if ($seance->date_heure <= new \DateTimeImmutable()) {
            return $this->refuser('Cette séance a déjà commencé.');
        }
        if ($seance->places_reservees < $seance->nombre_places) {
            return $this->refuser('Il reste des places : vous pouvez réserver directement.');
        }

        return $this->json($this->decrire($alertes->enregistrer($spectateur, $seance)));
    }

    // DELETE /api/seances/15/alerte-place : annuler l'alerte
    #[Route('/api/seances/{id}/alerte-place', name: 'alerte_place_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function supprimer(Seance $seance, #[CurrentUser] Utilisateur $spectateur, AlertesPlace $alertes): JsonResponse
    {
        $alertes->supprimer($spectateur, $seance);

        return $this->json($this->decrire(null));
    }

    private function refuser(string $message): JsonResponse
    {
        return $this->json(['message' => $message, 'errors' => ['seance' => [$message]]], 422);
    }
}