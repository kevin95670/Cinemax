<?php

namespace App\DataFixtures;

use App\Entity\Film;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

// Les "fixtures" remplissent la base avec des données de démonstration
// (le rôle d'un Seeder dans Collectif). Lancées avec doctrine:fixtures:load.
class DonneesDemoFixtures extends Fixture
{
    public function load(ObjectManager $gestionnaire): void
    {
        $films = [
            ["Nuit d'Ambre", 'thriller', 124, 'Camille Vasseur', '2026-11-25', '/affiches/nuit-ambre.webp'],
            ['Le Dernier Phare', 'drame', 108, null, '2026-10-14', '/affiches/le-dernier-phare.webp'],
            ["Course à l'Aube", 'science-fiction', 117, null, '2026-09-30', '/affiches/course-a-l-aube.webp'],
            ['Sable Rouge', 'aventure', 102, null, '2026-11-04', '/affiches/sable-rouge.webp'],
            ['Les Marées Noires', 'drame', 95, null, '2026-08-19', '/affiches/marees-noires.webp'],
        ];

        foreach ($films as [$titre, $genre, $duree_minutes, $realisateur, $date_sortie]) {
            $film = new Film();
            $film->titre = $titre;
            $film->genre = $genre;
            $film->duree_minutes = $duree_minutes;
            $film->realisateur = $realisateur;
            $film->date_sortie = new \DateTimeImmutable($date_sortie);

            // persist : "prépare" l'enregistrement. Rien n'est écrit en base tant qu'on n'a pas appelé flush.
            $gestionnaire->persist($film);
        }

        // flush : envoie tout à MySQL en une seule fois.
        $gestionnaire->flush();
    }
}