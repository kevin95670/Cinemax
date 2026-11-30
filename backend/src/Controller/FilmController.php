<?php

namespace App\Controller;

use App\Entity\Film;
use App\Entity\Utilisateur;
use App\Repository\FilmRepository;
use App\Requete\FilmRequete;
use App\Security\Voter\FilmVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class FilmController extends AbstractController
{
    // Les affiches envoyées par les gérants vivent ici (les affiches de démo sont dans le dossier du site)
    private const DOSSIER_AFFICHES = '/uploads/affiches/';

    // GET /api/films?genre=drame&recherche=phare
    #[Route('/api/films', name: 'films_lister', methods: ['GET'])]
    public function lister(Request $requete, FilmRepository $depot_films): JsonResponse
    {
        $films = $depot_films->lister($requete->query->get('genre'), $requete->query->get('recherche'));

        return $this->json($films, 200, [], ['groups' => ['lecture']]);
    }

    // POST /api/films : un gérant ajoute un film
    #[Route('/api/films', name: 'films_creer', methods: ['POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function creer(
        #[MapRequestPayload] FilmRequete $donnees,
        #[CurrentUser] Utilisateur $gerant,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        $film = new Film();
        $film->cree_par = $gerant;
        $this->remplir($film, $donnees);

        $gestionnaire->persist($film);
        $gestionnaire->flush();

        return $this->json($film, 201, [], ['groups' => ['lecture']]);
    }

    // PUT /api/films/12 : le créateur modifie son film
    #[Route('/api/films/{id}', name: 'films_modifier', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_GERANT')]
    public function modifier(Film $film, #[MapRequestPayload] FilmRequete $donnees, EntityManagerInterface $gestionnaire): JsonResponse
    {
        $this->denyAccessUnlessGranted(FilmVoter::MODIFIER, $film);

        $this->remplir($film, $donnees);
        $gestionnaire->flush();

        return $this->json($film, 200, [], ['groups' => ['lecture']]);
    }

    // POST /api/films/12/affiche : le créateur envoie l'affiche (fichier « affiche » en multipart)
    #[Route('/api/films/{id}/affiche', name: 'films_affiche', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function deposer_affiche(
        Film $film,
        Request $requete,
        ValidatorInterface $validateur,
        EntityManagerInterface $gestionnaire,
        #[Autowire('%kernel.project_dir%')] string $dossier_projet,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(FilmVoter::MODIFIER, $film);

        $fichier = $requete->files->get('affiche');
        if (! $fichier instanceof UploadedFile) {
            return $this->refuser("Aucun fichier reçu (ou fichier trop lourd). L'affiche doit faire 2 Mo au maximum.");
        }

        // Image : on vérifie que c'est vraiment une image JPEG, PNG ou WebP, de 2 Mo maximum
        $violations = $validateur->validate($fichier, new Image(
            maxSize: '2M',
            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
            maxSizeMessage: "L'affiche ne doit pas dépasser 2 Mo.",
            mimeTypesMessage: "L'affiche doit être une image JPEG, PNG ou WebP.",
            uploadIniSizeErrorMessage: "L'affiche ne doit pas dépasser 2 Mo.",
        ));
        if (count($violations) > 0) {
            return $this->refuser($violations[0]->getMessage());
        }

        // Un nom aléatoire : jamais le nom envoyé par l'utilisateur (risque d'écraser un fichier ou d'en cacher un)
        $nom = bin2hex(random_bytes(8)) . '.' . $fichier->guessExtension();
        $fichier->move($dossier_projet . '/public' . self::DOSSIER_AFFICHES, $nom);

        // On supprime l'ancienne affiche si elle avait été envoyée (jamais celles de démo)
        if ($film->affiche_chemin !== null && str_starts_with($film->affiche_chemin, self::DOSSIER_AFFICHES)) {
            @unlink($dossier_projet . '/public' . $film->affiche_chemin);
        }

        $film->affiche_chemin = self::DOSSIER_AFFICHES . $nom;
        $gestionnaire->flush();

        return $this->json($film, 200, [], ['groups' => ['lecture']]);
    }

    private function remplir(Film $film, FilmRequete $donnees): void
    {
        $film->titre = $donnees->titre;
        $film->genre = $donnees->genre;
        $film->duree_minutes = $donnees->duree_minutes;
        $film->date_sortie = $donnees->date_sortie;
        $film->synopsis = $donnees->synopsis;
        $film->realisateur = $donnees->realisateur;
        $film->acteurs = $donnees->acteurs;
        $film->bande_annonce_url = $donnees->bande_annonce_url;
    }

    private function refuser(string $message): JsonResponse
    {
        return $this->json(['message' => $message, 'errors' => ['affiche' => [$message]]], 422);
    }
}