<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\NotificationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class NotificationController extends AbstractController
{
    // GET /api/notifications : les 20 dernières notifications + le nombre de non lues (le badge de la cloche)
    #[Route('/api/notifications', name: 'notifications_lister', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function lister(#[CurrentUser] Utilisateur $utilisateur, NotificationRepository $depot_notifications): JsonResponse
    {
        return $this->json([
            'notifications' => $depot_notifications->lister_recentes($utilisateur),
            'non_lues' => $depot_notifications->compter_non_lues($utilisateur),
        ], 200, [], ['groups' => ['lecture']]);
    }

    // POST /api/notifications/lues : tout marquer comme lu (quand on ouvre la cloche)
    #[Route('/api/notifications/lues', name: 'notifications_marquer_lues', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function marquer_lues(#[CurrentUser] Utilisateur $utilisateur, NotificationRepository $depot_notifications): JsonResponse
    {
        $depot_notifications->marquer_toutes_lues($utilisateur);

        return $this->json(['non_lues' => 0]);
    }
}