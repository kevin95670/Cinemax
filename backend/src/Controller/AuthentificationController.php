<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use App\Requete\InscriptionRequete;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

class AuthentificationController extends AbstractController
{
    // Crée un compte, puis connecte directement la personne.
    #[Route('/api/inscription', name: 'api_inscription', methods: ['POST'])]
    public function inscrire(
        // #[MapRequestPayload] : Symfony lit le JSON, remplit InscriptionRequete et la valide.
        #[MapRequestPayload] InscriptionRequete $donnees,
        UtilisateurRepository $depot_utilisateurs,
        EntityManagerInterface $gestionnaire,
        UserPasswordHasherInterface $hacheur,
        Security $securite,
    ): JsonResponse {
        // Unique dans la base aussi, mais on vérifie avant pour renvoyer un message clair.
        if ($depot_utilisateurs->findOneBy(['email' => $donnees->email]) !== null) {
            return $this->json([
                'message' => 'Les données envoyées ne sont pas valides.',
                'errors' => ['email' => ['Cette adresse e-mail est déjà utilisée.']],
            ], 422);
        }

        $utilisateur = new Utilisateur();
        $utilisateur->nom = $donnees->nom;
        $utilisateur->email = $donnees->email;
        $utilisateur->role = $donnees->role;

        // Contrairement à Laravel (cast 'hashed'), Symfony ne hache RIEN tout seul :
        // on le fait ici, avec le "hacheur" fourni par Symfony.
        $utilisateur->mot_de_passe = $hacheur->hashPassword($utilisateur, $donnees->mot_de_passe);

        $gestionnaire->persist($utilisateur);
        $gestionnaire->flush();

        // Ouvre la session : Symfony dépose le cookie de session dans la réponse.
        $securite->login($utilisateur);

        return $this->json($utilisateur, 201, [], ['groups' => ['lecture']]);
    }

    // Le contrôle de l'e-mail et du mot de passe est fait AVANT cette fonction,
    // par "json_login" (voir security.yaml). Si on arrive ici, la personne est connectée.
    // En cas d'erreur, Symfony répond 401 sans appeler cette fonction.
    #[Route('/api/connexion', name: 'api_connexion', methods: ['POST'])]
    public function connecter(#[CurrentUser] ?Utilisateur $utilisateur): JsonResponse
    {
        if ($utilisateur === null) {
            return $this->json(['message' => 'E-mail ou mot de passe incorrect.'], 401);
        }

        return $this->json($utilisateur, 200, [], ['groups' => ['lecture']]);
    }

    // Ferme la session.
    #[Route('/api/deconnexion', name: 'api_deconnexion', methods: ['POST'])]
    public function deconnecter(Security $securite): JsonResponse
    {
        // false : pas de jeton CSRF à fournir (le cookie de session est en SameSite=Lax,
        // ce qui bloque déjà les requêtes venues d'un autre site).
        $securite->logout(false);

        return $this->json(['message' => 'Déconnecté']);
    }

    // Renvoie la personne actuellement connectée (le site s'en sert au chargement de la page).
    #[Route('/api/utilisateur', name: 'api_utilisateur', methods: ['GET'])]
    public function utilisateur_connecte(#[CurrentUser] ?Utilisateur $utilisateur): JsonResponse
    {
        if ($utilisateur === null) {
            return $this->json(['message' => 'Vous devez être connecté.'], Response::HTTP_UNAUTHORIZED);
        }

        return $this->json($utilisateur, 200, [], ['groups' => ['lecture']]);
    }
}