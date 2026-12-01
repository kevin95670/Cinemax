<?php

namespace App\Controller;

use App\Requete\MotDePasseOublieRequete;
use App\Requete\ReinitialisationRequete;
use App\Service\DemandeReinitialisation;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

class ReinitialisationController extends AbstractController
{
    // POST /api/mot-de-passe-oublie : envoie le lien par e-mail (public)
    #[Route('/api/mot-de-passe-oublie', name: 'mot_de_passe_oublie', methods: ['POST'])]
    public function demander(
        #[MapRequestPayload] MotDePasseOublieRequete $donnees,
        DemandeReinitialisation $reinitialisation,
    ): JsonResponse {
        $reinitialisation->demander($donnees->email);

        // Même réponse que le compte existe ou non : on ne révèle pas qui est inscrit
        return $this->json(['message' => "Si un compte existe avec cette adresse, un e-mail vient d'être envoyé."]);
    }

    // POST /api/mot-de-passe-reinitialise : choisit le nouveau mot de passe avec le jeton du lien (public)
    #[Route('/api/mot-de-passe-reinitialise', name: 'mot_de_passe_reinitialise', methods: ['POST'])]
    public function reinitialiser(
        #[MapRequestPayload] ReinitialisationRequete $donnees,
        DemandeReinitialisation $reinitialisation,
    ): JsonResponse {
        if (! $reinitialisation->reinitialiser($donnees->jeton, $donnees->nouveau_mot_de_passe)) {
            return $this->json([
                'message' => "Ce lien n'est plus valable.",
                'errors' => ['jeton' => ["Ce lien n'est plus valable. Refaites une demande de réinitialisation."]],
            ], 422);
        }

        return $this->json(['message' => 'Votre mot de passe a été modifié. Vous pouvez vous connecter.']);
    }
}