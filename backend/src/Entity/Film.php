<?php

namespace App\Entity;

use App\Repository\FilmRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// Une "entité" est une classe PHP qui représente une table : ici la table "film".
// C'est le rôle d'un modèle Eloquent dans Collectif. La différence : avec Doctrine,
// la structure de la table est décrite par les #[ORM\...] au-dessus des propriétés,
// et c'est de là que Symfony déduit la migration.
#[ORM\Entity(repositoryClass: FilmRepository::class)]
#[ORM\Table(name: 'film')]
class Film
{
    // Liste des genres acceptés. Film::LISTE_DES_GENRES pour la lire (comme LISTE_DES_SPORTS).
    public const LISTE_DES_GENRES = [
        'thriller', 'drame', 'comedie', 'science-fiction',
        'aventure', 'animation', 'documentaire', 'autre',
    ];

    // Les propriétés sont publiques : on écrit $film->titre, comme avec Eloquent.
    // Cela évite d'écrire un getter et un setter par colonne.

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 255)]
    public string $titre = '';

    #[ORM\Column(length: 50)]
    public string $genre = 'autre';

    #[ORM\Column]
    public int $duree_minutes = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $synopsis = null;

    #[ORM\Column(length: 150, nullable: true)]
    public ?string $realisateur = null;

    // DateTimeImmutable : une date qu'on ne modifie pas "sur place", ce qui évite
    // des bugs quand on la copie d'un objet à un autre.
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    public ?\DateTimeImmutable $date_sortie = null;

    // On stocke le chemin du fichier de l'affiche, pas l'image elle-même.
    #[ORM\Column(length: 255, nullable: true)]
    public ?string $affiche_chemin = null;
}