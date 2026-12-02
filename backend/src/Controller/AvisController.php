<?php

namespace App\Controller;

use App\Entity\Avis;
use App\Entity\Film;
use App\Entity\Utilisateur;
use App\Repository\AvisRepository;
use App\Requete\AvisRequete;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AvisController extends AbstractController
{
    // GET /api/films/12/avis : les avis d'un film (public). Ce que la personne peut faire est indiqué dans la réponse.
    #[Route('/api/films/{id}/avis', name: 'avis_lister', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function lister(Film $film, #[CurrentUser] ?Utilisateur $lecteur, AvisRepository $depot_avis): JsonResponse
    {
        $est_spectateur = $lecteur?->role === Utilisateur::ROLE_SPECTATEUR;
        $peut_moderer = $lecteur?->role === Utilisateur::ROLE_GERANT && $depot_avis->gerant_programme_le_film($lecteur, $film);
        $mon_avis = $est_spectateur ? $depot_avis->trouver($lecteur, $film) : null;
        $resume = $depot_avis->resumer($film);

        return $this->json([
            'moyenne' => $resume['moyenne'],
            'nombre' => $resume['nombre'],
            'avis' => array_map(
                fn (Avis $avis) => $this->decrire($avis, $lecteur),
                $depot_avis->lister_du_film($film, $peut_moderer),
            ),
            'mon_avis' => $mon_avis !== null ? $this->decrire($mon_avis, $lecteur) : null,
            // Vrai pour un spectateur qui a vu le film (qu'il ait déjà un avis ou non)
            'peut_donner_son_avis' => $est_spectateur && $depot_avis->a_vu_le_film($lecteur, $film),
            'peut_moderer' => $peut_moderer,
        ]);
    }

    // PUT /api/films/12/avis : donner son avis, ou le modifier s'il existe déjà
    #[Route('/api/films/{id}/avis', name: 'avis_enregistrer', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function enregistrer(
        Film $film,
        #[MapRequestPayload] AvisRequete $donnees,
        #[CurrentUser] Utilisateur $spectateur,
        AvisRepository $depot_avis,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        if (! $depot_avis->a_vu_le_film($spectateur, $film)) {
            return $this->json(['message' => "Vous pourrez donner votre avis après avoir vu ce film (une réservation sur une séance passée)."], 403);
        }

        $avis = $depot_avis->trouver($spectateur, $film);
        $est_nouveau = $avis === null;

        if ($est_nouveau) {
            $avis = new Avis();
            $avis->utilisateur = $spectateur;
            $avis->film = $film;
            $gestionnaire->persist($avis);
        } else {
            $avis->modifie_le = new \DateTimeImmutable();
        }

        $avis->note = $donnees->note;
        $commentaire = trim((string) $donnees->commentaire);
        $avis->commentaire = $commentaire !== '' ? $commentaire : null;

        try {
            $gestionnaire->flush();
        } catch (UniqueConstraintViolationException) {
            // Deux envois presque simultanés : l'autre vient d'enregistrer l'avis
            return $this->json(['message' => "Votre avis vient d'être enregistré. Rechargez la page."], 409);
        }

        return $this->json($this->decrire($avis, $spectateur), $est_nouveau ? 201 : 200);
    }

    // DELETE /api/films/12/avis : supprimer son avis (sans effet si on n'en a pas)
    #[Route('/api/films/{id}/avis', name: 'avis_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted('ROLE_SPECTATEUR')]
    public function supprimer(
        Film $film,
        #[CurrentUser] Utilisateur $spectateur,
        AvisRepository $depot_avis,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        $avis = $depot_avis->trouver($spectateur, $film);

        if ($avis !== null) {
            $gestionnaire->remove($avis);
            $gestionnaire->flush();
        }

        return $this->json(['message' => 'Votre avis a été supprimé.']);
    }

    // PUT /api/avis/5/masque : le gérant masque un avis
    #[Route('/api/avis/{id}/masque', name: 'avis_masquer', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_GERANT')]
    public function masquer(Avis $avis, #[CurrentUser] Utilisateur $gerant, AvisRepository $depot_avis, EntityManagerInterface $gestionnaire): JsonResponse
    {
        return $this->moderer($avis, true, $gerant, $depot_avis, $gestionnaire);
    }

    // DELETE /api/avis/5/masque : le gérant réaffiche un avis masqué
    #[Route('/api/avis/{id}/masque', name: 'avis_reafficher', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted('ROLE_GERANT')]
    public function reafficher(Avis $avis, #[CurrentUser] Utilisateur $gerant, AvisRepository $depot_avis, EntityManagerInterface $gestionnaire): JsonResponse
    {
        return $this->moderer($avis, false, $gerant, $depot_avis, $gestionnaire);
    }

    private function moderer(Avis $avis, bool $masque, Utilisateur $gerant, AvisRepository $depot_avis, EntityManagerInterface $gestionnaire): JsonResponse
    {
        // Seulement pour un film joué dans l'un de ses cinémas
        if (! $depot_avis->gerant_programme_le_film($gerant, $avis->film)) {
            throw $this->createAccessDeniedException();
        }

        $avis->est_masque = $masque;
        $gestionnaire->flush();

        return $this->json($this->decrire($avis, $gerant));
    }

    // Ce qui sort d'un avis : le nom abrégé de l'auteur (« Léa F. »), jamais son e-mail
    private function decrire(Avis $avis, ?Utilisateur $lecteur): array
    {
        return [
            'id' => $avis->id,
            'note' => $avis->note,
            'commentaire' => $avis->commentaire,
            'auteur' => $this->abreger_le_nom($avis->utilisateur->nom),
            'cree_le' => $avis->cree_le->format(\DATE_ATOM),
            'modifie_le' => $avis->modifie_le?->format(\DATE_ATOM),
            'est_masque' => $avis->est_masque,
            'est_le_mien' => $lecteur !== null && $avis->utilisateur->id === $lecteur->id,
        ];
    }

    // "Léa Fontaine" devient "Léa F."
    private function abreger_le_nom(string $nom): string
    {
        $mots = preg_split('/\s+/', trim($nom), -1, PREG_SPLIT_NO_EMPTY);
        if (count($mots) < 2) {
            return $nom;
        }

        return $mots[0] . ' ' . mb_strtoupper(mb_substr(end($mots), 0, 1)) . '.';
    }
}