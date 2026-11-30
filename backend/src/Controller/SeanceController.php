<?php

namespace App\Controller;

use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Repository\CinemaRepository;
use App\Repository\FilmRepository;
use App\Repository\SeanceRepository;
use App\Requete\SeanceRequete;
use App\Security\Voter\CinemaVoter;
use App\Service\AlertesFilm;
use App\Service\RetraitFilm;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class SeanceController extends AbstractController
{
    // GET /api/films/3/seances?jour=2026-12-01 : les séances à venir d'un film (public)
    #[Route('/api/films/{id}/seances', name: 'seances_du_film', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function lister_pour_film(Film $film, Request $requete, SeanceRepository $depot_seances): JsonResponse
    {
        $jour = $this->lire_jour($requete);
        if ($jour === false) {
            return $this->json(['message' => 'Le jour doit être au format AAAA-MM-JJ.'], 400);
        }

        return $this->json($depot_seances->lister_a_venir(film: $film, jour: $jour), 200, [], ['groups' => ['lecture']]);
    }

    // GET /api/cinemas/2/seances?jour=2026-12-01 : la programmation d'un cinéma (public)
    #[Route('/api/cinemas/{id}/seances', name: 'seances_du_cinema', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function lister_pour_cinema(Cinema $cinema, Request $requete, SeanceRepository $depot_seances): JsonResponse
    {
        $jour = $this->lire_jour($requete);
        if ($jour === false) {
            return $this->json(['message' => 'Le jour doit être au format AAAA-MM-JJ.'], 400);
        }

        return $this->json($depot_seances->lister_a_venir(cinema: $cinema, jour: $jour), 200, [], ['groups' => ['lecture']]);
    }

    // GET /api/mon-cinema/seances : tout ce que le gérant a programmé, séances retirées comprises
    #[Route('/api/mon-cinema/seances', name: 'seances_du_gerant', methods: ['GET'])]
    #[IsGranted('ROLE_GERANT')]
    public function lister_pour_gerant(#[CurrentUser] Utilisateur $gerant, SeanceRepository $depot_seances): JsonResponse
    {
        return $this->json($depot_seances->lister_a_venir_du_gerant($gerant), 200, [], ['groups' => ['lecture']]);
    }

    // POST /api/seances : un gérant programme une séance dans son cinéma
    #[Route('/api/seances', name: 'seances_creer', methods: ['POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function creer(
        #[MapRequestPayload] SeanceRequete $donnees,
        FilmRepository $depot_films,
        CinemaRepository $depot_cinemas,
        EntityManagerInterface $gestionnaire,
        AlertesFilm $alertes,
    ): JsonResponse {
        $cinema = $depot_cinemas->find($donnees->cinema_id);
        $film = $depot_films->find($donnees->film_id);

        $erreurs = [];
        if ($cinema === null) {
            $erreurs['cinema_id'][] = "Ce cinéma n'existe pas.";
        }
        if ($film === null) {
            $erreurs['film_id'][] = "Ce film n'existe pas.";
        }
        if ($erreurs !== []) {
            return $this->json(['message' => 'Les données envoyées ne sont pas valides.', 'errors' => $erreurs], 422);
        }

        // Un gérant ne programme que dans SON cinéma (403 sinon)
        $this->denyAccessUnlessGranted(CinemaVoter::MODIFIER, $cinema);

        $seance = new Seance();
        $seance->cinema = $cinema;
        $this->remplir($seance, $donnees, $film);

        $gestionnaire->persist($seance);
        $gestionnaire->flush();

        // Des spectateurs attendent peut-être ce film près de chez eux : on les prévient
        $alertes->prevenir($film, $cinema);

        return $this->json($seance, 201, [], ['groups' => ['lecture']]);
    }

    // PUT /api/seances/15 : le gérant modifie une de ses séances
    #[Route('/api/seances/{id}', name: 'seances_modifier', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_GERANT')]
    public function modifier(
        Seance $seance,
        #[MapRequestPayload] SeanceRequete $donnees,
        FilmRepository $depot_films,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        // On vérifie les droits sur le cinéma de la séance
        $this->denyAccessUnlessGranted(CinemaVoter::MODIFIER, $seance->cinema);

        $film = $depot_films->find($donnees->film_id);
        if ($film === null) {
            return $this->json([
                'message' => 'Les données envoyées ne sont pas valides.',
                'errors' => ['film_id' => ["Ce film n'existe pas."]],
            ], 422);
        }

        // On ne peut pas descendre sous le nombre de places déjà réservées
        if ($donnees->nombre_places < $seance->places_reservees) {
            return $this->json([
                'message' => 'Les données envoyées ne sont pas valides.',
                'errors' => ['nombre_places' => ["Il y a déjà {$seance->places_reservees} places réservées sur cette séance."]],
            ], 422);
        }

        // Le cinéma d'une séance ne change jamais : $donnees->cinema_id est ignoré ici.
        $this->remplir($seance, $donnees, $film);
        $gestionnaire->flush();

        return $this->json($seance, 200, [], ['groups' => ['lecture']]);
    }

    // POST /api/cinemas/2/films/3/retrait : « Ne plus jouer ce film »
    // #[MapEntity(id: 'film_id')] : Symfony cherche le Film dont l'id est dans {film_id}.
    #[Route('/api/cinemas/{id}/films/{film_id}/retrait', name: 'seances_ne_plus_jouer', requirements: ['id' => '\d+', 'film_id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function ne_plus_jouer(
        Cinema $cinema,
        #[MapEntity(id: 'film_id')] Film $film,
        SeanceRepository $depot_seances,
        RetraitFilm $retrait,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(CinemaVoter::MODIFIER, $cinema);

        $nombre = $depot_seances->changer_retrait($cinema, $film, true);

        // Les personnes qui avaient réservé une séance de ce film sont prévenues
        if ($nombre > 0) {
            $retrait->prevenir_spectateurs($cinema, $film);
        }

        return $this->json(['seances_modifiees' => $nombre]);
    }

    // DELETE /api/cinemas/2/films/3/retrait : « Reprogrammer ce film »
    #[Route('/api/cinemas/{id}/films/{film_id}/retrait', name: 'seances_reprogrammer', requirements: ['id' => '\d+', 'film_id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted('ROLE_GERANT')]
    public function reprogrammer(
        Cinema $cinema,
        #[MapEntity(id: 'film_id')] Film $film,
        SeanceRepository $depot_seances,
        AlertesFilm $alertes,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(CinemaVoter::MODIFIER, $cinema);

        $nombre = $depot_seances->changer_retrait($cinema, $film, false);

        // Le film est de nouveau à l'affiche : on prévient ceux qui l'attendaient (seulement si des séances ont bougé)
        if ($nombre > 0) {
            $alertes->prevenir($film, $cinema);
        }

        return $this->json(['seances_modifiees' => $nombre]);
    }

    private function remplir(Seance $seance, SeanceRequete $donnees, Film $film): void
    {
        $seance->film = $film;
        $seance->salle = $donnees->salle;
        $seance->date_heure = $donnees->date_heure;
        $seance->version = $donnees->version;
        $seance->nombre_places = $donnees->nombre_places;
    }

    // Lit ?jour=AAAA-MM-JJ. Renvoie null s'il est absent, false s'il est mal écrit.
    private function lire_jour(Request $requete): string|false|null
    {
        $jour = $requete->query->get('jour');

        if ($jour === null || $jour === '') {
            return null;
        }

        // Le "!" met l'heure à zéro : sans lui, createFromFormat prendrait l'heure actuelle
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $jour);

        return ($date !== false && $date->format('Y-m-d') === $jour) ? $jour : false;
    }
}