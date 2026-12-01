<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\CinemaRepository;
use App\Requete\MotDePasseRequete;
use App\Requete\PositionRequete;
use App\Requete\ProfilRequete;
use App\Requete\SuppressionCompteRequete;
use App\Service\SuppressionCompte;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ProfilController extends AbstractController
{
    // PUT /api/utilisateur : la personne connectée modifie son profil (son nom)
    #[Route('/api/utilisateur', name: 'utilisateur_modifier', methods: ['PUT'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function modifier(
        #[MapRequestPayload] ProfilRequete $donnees,
        #[CurrentUser] Utilisateur $utilisateur,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        $utilisateur->nom = trim($donnees->nom);
        $gestionnaire->flush();

        return $this->json($utilisateur, 200, [], ['groups' => ['lecture']]);
    }

    // DELETE /api/utilisateur : supprimer son compte (il faut donner son mot de passe)
    #[Route('/api/utilisateur', name: 'utilisateur_supprimer', methods: ['DELETE'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function supprimer(
        #[MapRequestPayload] SuppressionCompteRequete $donnees,
        #[CurrentUser] Utilisateur $utilisateur,
        UserPasswordHasherInterface $hacheur,
        CinemaRepository $depot_cinemas,
        SuppressionCompte $suppression,
        Security $securite,
    ): JsonResponse {
        if (! $hacheur->isPasswordValid($utilisateur, $donnees->mot_de_passe)) {
            return $this->json([
                'message' => "Le mot de passe n'est pas correct.",
                'errors' => ['mot_de_passe' => ["Le mot de passe n'est pas correct."]],
            ], 422);
        }

        // Un gérant garde la responsabilité de ses cinémas : leurs séances ont des réservations de spectateurs
        $nombre_cinemas = $depot_cinemas->count(['gerant' => $utilisateur]);
        if ($nombre_cinemas > 0) {
            return $this->json([
                'message' => "Vous gérez encore {$nombre_cinemas} cinéma(s) : un gérant ne peut pas supprimer son compte tant qu'il a des cinémas.",
            ], 409);
        }

        // On ferme la session AVANT la suppression : le compte n'existera plus après
        $securite->logout(false);
        $suppression->supprimer($utilisateur);

        return $this->json(['message' => 'Votre compte a été supprimé.']);
    }

    // PUT /api/utilisateur/mot-de-passe : changer son mot de passe (il faut donner l'ancien)
    #[Route('/api/utilisateur/mot-de-passe', name: 'utilisateur_mot_de_passe', methods: ['PUT'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function changer_mot_de_passe(
        #[MapRequestPayload] MotDePasseRequete $donnees,
        #[CurrentUser] Utilisateur $utilisateur,
        UserPasswordHasherInterface $hacheur,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        if (! $hacheur->isPasswordValid($utilisateur, $donnees->mot_de_passe_actuel)) {
            return $this->json([
                'message' => "Le mot de passe actuel n'est pas correct.",
                'errors' => ['mot_de_passe_actuel' => ["Le mot de passe actuel n'est pas correct."]],
            ], 422);
        }

        $utilisateur->mot_de_passe = $hacheur->hashPassword($utilisateur, $donnees->nouveau_mot_de_passe);
        $gestionnaire->flush();

        return $this->json(['message' => 'Votre mot de passe a été modifié.']);
    }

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