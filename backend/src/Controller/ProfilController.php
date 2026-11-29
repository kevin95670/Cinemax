<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Requete\PositionRequete;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ProfilController extends AbstractController
{
    // PUT /api/utilisateur/position : la personne connectée enregistre où elle se trouve
    #[Route('/api/utilisateur/position', name: 'utilisateur_position', methods: ['PUT'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function enregistrer_position(
        #[MapRequestPayload] PositionRequete $donnees,
        #[CurrentUser] Utilisateur $utilisateur,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        $utilisateur->latitude = $donnees->latitude;
        $utilisateur->longitude = $donnees->longitude;
        if ($donnees->ville !== null) {
            $utilisateur->ville = $donnees->ville;
        }

        $gestionnaire->flush();

        return $this->json($utilisateur, 200, [], ['groups' => ['lecture']]);
    }
}