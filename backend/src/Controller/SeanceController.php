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
use App\Requete\SerieSeancesRequete;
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
        SeanceRepository $depot_seances,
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

        // La salle doit être libre sur ce créneau
        $conflit = $this->message_de_conflit($depot_seances, $cinema, $film, $donnees->salle, $donnees->date_heure);
        if ($conflit !== null) {
            return $this->refuser('date_heure', $conflit);
        }

        $seance = new Seance();
        $seance->cinema = $cinema;
        $this->remplir($seance, $donnees, $film);

        $gestionnaire->persist($seance);
        $gestionnaire->flush();

        // Des spectateurs attendent peut-être ce film près de chez eux : on les prévient
        $alertes->prevenir($film, $cinema);

        return $this->json($seance, 201, [], ['groups' => ['lecture']]);
    }

    // POST /api/seances/serie : programmer d'un coup une série de séances
    // (ce film, cette salle, cette heure, ces jours de la semaine, entre deux dates).
    // Les créneaux déjà pris ou passés sont ignorés et signalés ; les autres sont créés.
    #[Route('/api/seances/serie', name: 'seances_serie', methods: ['POST'])]
    #[IsGranted('ROLE_GERANT')]
    public function creer_serie(
        #[MapRequestPayload] SerieSeancesRequete $donnees,
        FilmRepository $depot_films,
        CinemaRepository $depot_cinemas,
        SeanceRepository $depot_seances,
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

        $this->denyAccessUnlessGranted(CinemaVoter::MODIFIER, $cinema);

        // setTime(0, 0) : on ne garde que le jour, l'heure vient du champ « heure »
        $debut = $donnees->date_debut->setTime(0, 0);
        $fin = $donnees->date_fin->setTime(0, 0);

        if ($fin > $debut->modify('+' . SerieSeancesRequete::JOURS_MAXIMUM . ' days')) {
            return $this->refuser('date_fin', 'La période ne peut pas dépasser ' . SerieSeancesRequete::JOURS_MAXIMUM . ' jours.');
        }

        [$heure, $minute] = array_map('intval', explode(':', $donnees->heure));
        $maintenant = new \DateTimeImmutable();
        $creees = 0;
        $ignorees = [];

        for ($jour = $debut; $jour <= $fin; $jour = $jour->modify('+1 day')) {
            // format('N') : 1 pour lundi … 7 pour dimanche
            if (! in_array((int) $jour->format('N'), $donnees->jours, true)) {
                continue;
            }

            $date_heure = $jour->setTime($heure, $minute);
            $libelle = $date_heure->format('d/m \à H\hi');

            if ($date_heure <= $maintenant) {
                $ignorees[] = "Le $libelle : ce moment est déjà passé.";
                continue;
            }

            $conflit = $this->message_de_conflit($depot_seances, $cinema, $film, $donnees->salle, $date_heure);
            if ($conflit !== null) {
                $ignorees[] = "Le $libelle : $conflit";
                continue;
            }

            $seance = new Seance();
            $seance->cinema = $cinema;
            $seance->film = $film;
            $seance->salle = $donnees->salle;
            $seance->date_heure = $date_heure;
            $seance->version = $donnees->version;
            $seance->nombre_places = $donnees->nombre_places;
            $gestionnaire->persist($seance);
            $creees++;
        }

        if ($creees === 0) {
            return $this->json([
                'message' => "Aucune séance n'a été créée.",
                'errors' => ['serie' => $ignorees ?: ['Aucun des jours choisis ne tombe dans cette période.']],
            ], 422);
        }

        $gestionnaire->flush();
        $alertes->prevenir($film, $cinema);

        return $this->json(['creees' => $creees, 'ignorees' => $ignorees], 201);
    }

    // PUT /api/seances/15 : le gérant modifie une de ses séances
    #[Route('/api/seances/{id}', name: 'seances_modifier', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_GERANT')]
    public function modifier(
        Seance $seance,
        #[MapRequestPayload] SeanceRequete $donnees,
        FilmRepository $depot_films,
        SeanceRepository $depot_seances,
        EntityManagerInterface $gestionnaire,
    ): JsonResponse {
        // On vérifie les droits sur le cinéma de la séance
        $this->denyAccessUnlessGranted(CinemaVoter::MODIFIER, $seance->cinema);

        $film = $depot_films->find($donnees->film_id);
        if ($film === null) {
            return $this->refuser('film_id', "Ce film n'existe pas.");
        }

        // On ne peut pas descendre sous le nombre de places déjà réservées
        if ($donnees->nombre_places < $seance->places_reservees) {
            return $this->refuser('nombre_places', "Il y a déjà {$seance->places_reservees} places réservées sur cette séance.");
        }

        // La salle doit être libre sur le nouveau créneau (la séance ne compte pas contre elle-même)
        $conflit = $this->message_de_conflit($depot_seances, $seance->cinema, $film, $donnees->salle, $donnees->date_heure, $seance->id);
        if ($conflit !== null) {
            return $this->refuser('date_heure', $conflit);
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

    // Un message prêt à afficher si la salle est déjà prise sur ce créneau, sinon null
    private function message_de_conflit(
        SeanceRepository $depot_seances,
        Cinema $cinema,
        Film $film,
        string $salle,
        \DateTimeImmutable $debut,
        ?int $ignorer_id = null,
    ): ?string {
        $conflit = $depot_seances->trouver_conflit($cinema, $salle, $debut, $film->duree_minutes, $ignorer_id);
        if ($conflit === null) {
            return null;
        }

        $fin = $conflit->date_heure->modify("+{$conflit->film->duree_minutes} minutes");

        return sprintf(
            '%s est déjà occupée par « %s » de %s à %s (prévoyez %d minutes entre deux séances).',
            $conflit->salle,
            $conflit->film->titre,
            $conflit->date_heure->format('H\hi'),
            $fin->format('H\hi'),
            SeanceRepository::MARGE_MINUTES,
        );
    }

    // Une erreur 422 sur un champ, au format habituel de l'API
    private function refuser(string $champ, string $message): JsonResponse
    {
        return $this->json(['message' => 'Les données envoyées ne sont pas valides.', 'errors' => [$champ => [$message]]], 422);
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