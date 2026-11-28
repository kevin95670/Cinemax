<?php

namespace App\Controller;

use App\Entity\Cinema;
use App\Entity\Utilisateur;
use App\Repository\CinemaRepository;
use App\Requete\CinemaRequete;
use App\Security\Voter\CinemaVoter;
use App\Service\GeocodageAdresse;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CinemaController extends AbstractController
{
    // GET /api/cinemas : la liste (publique)
    #[Route('/api/cinemas', name: 'cinemas_lister', methods: ['GET'])]
    public function lister(CinemaRepository $depot_cinemas): JsonResponse
    {
        return $this->json($depot_cinemas->findBy([], ['nom' => 'ASC']), 200, [], ['groups' => ['lecture']]);
    }

    // GET /api/cinemas/12 : un cinéma (public).
    // Symfony cherche tout seul le Cinema d'identifiant 12 (comme le route model binding de Laravel),
    // et répond 404 s'il n'existe pas.
    #[Route('/api/cinemas/{id}', name: 'cinemas_afficher', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function afficher(Cinema $cinema): JsonResponse
    {
        return $this->json($cinema, 200, [], ['groups' => ['lecture']]);
    }

    // GET /api/mon-cinema : le cinéma du gérant connecté
    // #[IsGranted('ROLE_GERANT')] : 401 si personne n'est connecté, 403 si c'est un spectateur.
    #[Route('/api/mon-cinema', name: 'cinemas_mon_cinema', methods: ['GET'])]
    #[IsGranted('ROLE_GERANT')]
    public function mon_cinema(#[CurrentUser] Utilisateur $gerant, CinemaRepository $depot_cinemas): JsonResponse
    {
        $cinema = $depot_cinemas->findOneBy(['gerant' => $gerant], ['id' => 'ASC']);

        if ($cinema === null) {
            return $this->json(['message' => "Vous n'avez pas encore créé votre cinéma."], 404);
        }

        return $this->json($cinema, 200, [], ['groups' => ['lecture']]);
    }

    // POST /api/cinemas : un gérant crée son cinéma
    #[Route('/api/cinemas', name: 'cinemas_creer', methods: ['POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function creer(
        #[MapRequestPayload] CinemaRequete $donnees,
        #[CurrentUser] Utilisateur $gerant,
        GeocodageAdresse $geocodage,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        $cinema = new Cinema();
        $cinema->gerant = $gerant;
        $this->remplir($cinema, $donnees, $geocodage);

        $gestionnaire->persist($cinema);
        $gestionnaire->flush();

        return $this->json($cinema, 201, [], ['groups' => ['lecture']]);
    }

    // PUT /api/cinemas/12 : le gérant modifie SON cinéma
    #[Route('/api/cinemas/{id}', name: 'cinemas_modifier', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_GERANT')]
    public function modifier(
        Cinema $cinema,
        #[MapRequestPayload] CinemaRequete $donnees,
        GeocodageAdresse $geocodage,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        // Répond 403 si ce cinéma n'appartient pas au gérant connecté (voir CinemaVoter)
        $this->denyAccessUnlessGranted(CinemaVoter::MODIFIER, $cinema);

        $this->remplir($cinema, $donnees, $geocodage);
        $gestionnaire->flush();   // pas de persist : le cinéma existe déjà, Doctrine le suit

        return $this->json($cinema, 200, [], ['groups' => ['lecture']]);
    }

    // Recopie les données reçues dans le cinéma. Le géocodage n'est refait que si l'adresse
    // a changé (ou si on n'avait pas trouvé de coordonnées) : inutile d'appeler l'API sinon.
    private function remplir(Cinema $cinema, CinemaRequete $donnees, GeocodageAdresse $geocodage): void
    {
        $adresse_a_change = $cinema->adresse !== $donnees->adresse || $cinema->ville !== $donnees->ville;

        $cinema->nom = $donnees->nom;
        $cinema->adresse = $donnees->adresse;
        $cinema->ville = $donnees->ville;
        $cinema->nombre_salles = $donnees->nombre_salles;
        $cinema->tarif_plein_centimes = $donnees->tarif_plein_centimes;
        $cinema->tarif_reduit_centimes = $donnees->tarif_reduit_centimes;
        $cinema->services = array_values($donnees->services);

        if ($adresse_a_change || $cinema->latitude === null) {
            $coordonnees = $geocodage->trouver_coordonnees($cinema->adresse, $cinema->ville);
            // ?? null : si l'adresse n'est pas trouvée, on remet les coordonnées à vide
            $cinema->latitude = $coordonnees['latitude'] ?? null;
            $cinema->longitude = $coordonnees['longitude'] ?? null;
        }
    }

    // GET /api/mes-cinemas : tous les cinémas du gérant connecté (un gérant peut en avoir plusieurs)
    #[Route('/api/mes-cinemas', name: 'cinemas_du_gerant', methods: ['GET'])]
    #[IsGranted('ROLE_GERANT')]
    public function lister_du_gerant(#[CurrentUser] Utilisateur $gerant, CinemaRepository $depot_cinemas): JsonResponse
    {
        return $this->json($depot_cinemas->findBy(['gerant' => $gerant], ['nom' => 'ASC']), 200, [], ['groups' => ['lecture']]);
    }
}