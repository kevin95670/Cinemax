<?php

namespace App\Service;

use App\Entity\AlerteFilm;
use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Notification;
use App\Entity\Utilisateur;
use App\Repository\AlerteFilmRepository;
use Doctrine\ORM\EntityManagerInterface;

class AlertesFilm
{
    public function __construct(
        private EntityManagerInterface $gestionnaire,
        private AlerteFilmRepository $depot_alertes,
        private Notificateur $notificateur,
    ) {
    }

    // Crée l'alerte, ou la met à jour si la personne en avait déjà une pour ce film
    public function enregistrer(Utilisateur $spectateur, Film $film, float $latitude, float $longitude, int $rayon_km): AlerteFilm
    {
        $alerte = $this->depot_alertes->trouver($spectateur, $film) ?? new AlerteFilm();
        $alerte->utilisateur = $spectateur;
        $alerte->film = $film;
        $alerte->latitude = $latitude;
        $alerte->longitude = $longitude;
        $alerte->rayon_km = $rayon_km;

        $this->gestionnaire->persist($alerte);
        $this->gestionnaire->flush();

        return $alerte;
    }

    public function supprimer(Utilisateur $spectateur, Film $film): void
    {
        $alerte = $this->depot_alertes->trouver($spectateur, $film);

        if ($alerte !== null) {
            $this->gestionnaire->remove($alerte);
            $this->gestionnaire->flush();
        }
    }

    // À appeler quand un film devient disponible dans un cinéma (séance créée, film reprogrammé).
    // Prévient chaque personne dont l'alerte couvre ce cinéma, puis supprime son alerte.
    // Renvoie le nombre de personnes prévenues.
    public function prevenir(Film $film, Cinema $cinema): int
    {
        // Un cinéma sans position ne peut pas être « près » de quelqu'un
        if ($cinema->latitude === null || $cinema->longitude === null) {
            return 0;
        }

        $prevenues = 0;

        foreach ($this->depot_alertes->lister_du_film($film) as $alerte) {
            $distance = CalculDistance::en_kilometres($alerte->latitude, $alerte->longitude, $cinema->latitude, $cinema->longitude);

            if ($distance > $alerte->rayon_km) {
                continue;
            }

            // On supprime l'alerte AVANT de prévenir : si quelque chose échoue ensuite,
            // la personne ne sera pas prévenue deux fois.
            $spectateur = $alerte->utilisateur;
            $this->gestionnaire->remove($alerte);
            $this->gestionnaire->flush();

            $this->notificateur->notifier(
                $spectateur,
                Notification::TYPE_FILM_PROGRAMME,
                'film programmé près de chez vous',
                sprintf(
                    'Bonne nouvelle : « %s » est programmé au %s, à %s km de chez vous.',
                    $film->titre,
                    $cinema->nom,
                    number_format($distance, 1, ',', ''),
                ),
                '/films/' . $film->id,
            );

            $prevenues++;
        }

        return $prevenues;
    }
}