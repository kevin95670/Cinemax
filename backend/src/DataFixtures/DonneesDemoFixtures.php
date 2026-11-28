<?php

namespace App\DataFixtures;

use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// Les "fixtures" remplissent la base avec des données de démonstration
// (le rôle d'un Seeder dans Collectif). Lancées avec doctrine:fixtures:load.
class DonneesDemoFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hacheur)
    {
    }

    public function load(ObjectManager $gestionnaire): void
    {
        $films = $this->creer_films($gestionnaire);
        $cinemas = $this->creer_comptes_et_cinemas($gestionnaire);
        $this->creer_seances($gestionnaire, $films, $cinemas);

        // flush : envoie tout à MySQL en une seule fois.
        $gestionnaire->flush();
    }

    // Renvoie les films rangés par titre : ['Nuit d'Ambre' => Film, ...]
    private function creer_films(ObjectManager $gestionnaire): array
    {
        // titre, genre, durée en minutes, réalisateur, date de sortie, affiche, acteurs, synopsis
        $donnees = [
            [
                "Nuit d'Ambre", 'thriller', 124, 'Camille Vasseur', '2026-11-25', '/affiches/nuit-ambre.webp',
                'Léa Marchand, Idris Okoye, Sabine Rochet',
                "Une nuit d'automne, une inspectrice reçoit un appel anonyme : quelqu'un lui promet de lui livrer le coupable d'une affaire classée depuis dix ans. Mais chaque indice la ramène à sa propre famille.",
            ],
            [
                'Le Dernier Phare', 'drame', 108, null, '2026-10-14', '/affiches/le-dernier-phare.webp',
                'Gaspard Lenoir, Inès Marchetti',
                "Sur une île battue par les tempêtes, le dernier gardien de phare refuse l'automatisation de son poste. L'arrivée d'une jeune ingénieure va bousculer ses certitudes et réveiller de vieux secrets.",
            ],
            [
                "Course à l'Aube", 'science-fiction', 117, null, '2026-09-30', '/affiches/course-a-l-aube.webp',
                'Tom Verdier, Aya Nakamura-Roy, Elias Brandt',
                "En 2089, un pilote de course est recruté pour un dernier défi : traverser une planète dont le jour dure moins d'une heure. Chaque tour de piste le rapproche d'une vérité sur sa mission.",
            ],
            [
                'Sable Rouge', 'aventure', 102, null, '2026-11-04', '/affiches/sable-rouge.webp',
                'Malik Benali, Noé Garnier, Clara Dupuis',
                "Deux frères traversent un désert pour retrouver la carte d'un trésor que leur père a caché avant de disparaître. Entre tempêtes et rencontres imprévues, ils découvrent ce qu'il leur a vraiment laissé.",
            ],
            [
                'Les Marées Noires', 'drame', 95, null, '2026-08-19', '/affiches/marees-noires.webp',
                'Hélène Brunet, Yann Kervella',
                "Un village de pêcheurs voit sa vie basculer quand une marée noire souille la côte. Une institutrice décide de rassembler les habitants pour sauver ce qui peut l'être.",
            ],
        ];

        $films = [];
        foreach ($donnees as [$titre, $genre, $duree_minutes, $realisateur, $date_sortie, $affiche_chemin, $acteurs, $synopsis]) {
            $film = new Film();
            $film->titre = $titre;
            $film->genre = $genre;
            $film->duree_minutes = $duree_minutes;
            $film->realisateur = $realisateur;
            $film->date_sortie = new \DateTimeImmutable($date_sortie);
            $film->affiche_chemin = $affiche_chemin;
            $film->acteurs = $acteurs;
            $film->synopsis = $synopsis;

            // persist : "prépare" l'enregistrement. Rien n'est écrit en base avant flush.
            $gestionnaire->persist($film);
            $films[$titre] = $film;
        }

        return $films;
    }

    private function creer_compte(ObjectManager $gestionnaire, string $nom, string $email, string $role): Utilisateur
    {
        $utilisateur = new Utilisateur();
        $utilisateur->nom = $nom;
        $utilisateur->email = $email;
        $utilisateur->role = $role;
        $utilisateur->mot_de_passe = $this->hacheur->hashPassword($utilisateur, 'motdepasse');

        $gestionnaire->persist($utilisateur);

        return $utilisateur;
    }

    // Renvoie les cinémas rangés par nom
    private function creer_comptes_et_cinemas(ObjectManager $gestionnaire): array
    {
        $this->creer_compte($gestionnaire, 'Léa Fontaine', 'spectateur@cinemax.test', Utilisateur::ROLE_SPECTATEUR);
        $gerant_aurore = $this->creer_compte($gestionnaire, 'Karim Aubert', 'gerant@cinemax.test', Utilisateur::ROLE_GERANT);
        $gerant_autres = $this->creer_compte($gestionnaire, 'Sophie Marchand', 'gerant2@cinemax.test', Utilisateur::ROLE_GERANT);

        // nom, adresse, ville, latitude, longitude, salles, plein tarif, tarif réduit, services, gérant
        // Les coordonnées sont écrites ici (pas de géocodage) pour que la démo marche sans Internet.
        $donnees = [
            ['Ciné Aurore', '12 rue de la Roquette', 'Paris', 48.8553, 2.3750, 6, 1150, 850, ['dolby-atmos', 'acces-pmr', 'bar-confiserie'], $gerant_aurore],
            ['Le Studio Verlaine', '8 rue Madame', 'Paris', 48.8500, 2.3300, 3, 1000, 750, ['acces-pmr'], $gerant_autres],
            ['Grand Écran Bastille', '40 rue de Lyon', 'Paris', 48.8490, 2.3720, 10, 1300, 950, ['dolby-atmos', 'salle-4dx', 'bar-confiserie', 'parking'], $gerant_autres],
        ];

        $cinemas = [];
        foreach ($donnees as [$nom, $adresse, $ville, $latitude, $longitude, $salles, $plein, $reduit, $services, $gerant]) {
            $cinema = new Cinema();
            $cinema->nom = $nom;
            $cinema->adresse = $adresse;
            $cinema->ville = $ville;
            $cinema->latitude = $latitude;
            $cinema->longitude = $longitude;
            $cinema->nombre_salles = $salles;
            $cinema->tarif_plein_centimes = $plein;
            $cinema->tarif_reduit_centimes = $reduit;
            $cinema->services = $services;
            $cinema->gerant = $gerant;

            $gestionnaire->persist($cinema);
            $cinemas[$nom] = $cinema;
        }

        return $cinemas;
    }

    // Les mêmes horaires chaque jour pendant 7 jours, à partir d'aujourd'hui.
    // Les séances déjà passées aujourd'hui ne sortent pas dans le site (il ne montre que les séances à venir).
    private function creer_seances(ObjectManager $gestionnaire, array $films, array $cinemas): void
    {
        // cinéma => film => liste de [heure, version, nombre de places]
        $programmation = [
            'Ciné Aurore' => [
                "Nuit d'Ambre" => [['14:00', 'VF', 120], ['17:15', 'VOST', 90], ['20:45', 'VF', 120]],
                'Le Dernier Phare' => [['15:30', 'VF', 90], ['19:00', 'VOST', 90]],
                "Course à l'Aube" => [['18:15', 'VF', 120], ['21:30', 'VF', 120]],
            ],
            'Le Studio Verlaine' => [
                "Nuit d'Ambre" => [['19:30', 'VOST', 60], ['22:00', 'VF', 60]],
                'Sable Rouge' => [['16:00', 'VF', 60]],
                'Les Marées Noires' => [['20:30', 'VOST', 60]],
            ],
            'Grand Écran Bastille' => [
                "Nuit d'Ambre" => [['13:30', 'VF', 150], ['16:10', 'VF', 150], ['21:10', 'VOST', 150]],
                'Sable Rouge' => [['18:00', 'VF', 150]],
                "Course à l'Aube" => [['14:00', 'VF', 150]],
            ],
        ];

        for ($decalage_jours = 0; $decalage_jours < 7; $decalage_jours++) {
            foreach ($programmation as $nom_cinema => $films_du_cinema) {
                foreach ($films_du_cinema as $titre_film => $horaires) {
                    foreach ($horaires as $numero => [$heure, $version, $nombre_places]) {
                        $seance = new Seance();
                        $seance->cinema = $cinemas[$nom_cinema];
                        $seance->film = $films[$titre_film];
                        $seance->salle = 'Salle ' . ($numero + 1);
                        $seance->date_heure = new \DateTimeImmutable("+{$decalage_jours} days {$heure}");
                        $seance->version = $version;
                        $seance->nombre_places = $nombre_places;

                        $gestionnaire->persist($seance);
                    }
                }
            }
        }
    }
}